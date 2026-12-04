<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CampusModel;
use App\Models\StaffProfileModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use RuntimeException;
use Throwable;

final class StaffAccountService
{
    /** @var list<string> */
    private const CAMPUS_SCOPED_GROUPS = ['registrar', 'cashier'];

    public function __construct(
        private readonly CampusModel $campuses = new CampusModel(),
        private readonly StaffProfileModel $profiles = new StaffProfileModel(),
    ) {
    }

    public function indexData(): array
    {
        $authConfig = config('Auth');
        $tables = $authConfig->tables;
        $users = db_connect()->table($tables['users'] . ' u')
            ->select('u.id, u.username, u.active, i.secret AS email, GROUP_CONCAT(DISTINCT gu.group SEPARATOR ", ") AS groups, c.name AS campus, sp.campus_id, sp.supervisor_user_id, supervisor.username AS supervisor_name')
            ->join($tables['identities'] . ' i', "i.user_id = u.id AND i.type = 'email_password'", 'left')
            ->join($tables['groups_users'] . ' gu', 'gu.user_id = u.id', 'left')
            ->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
            ->join('campuses c', 'c.id = sp.campus_id', 'left')
            ->join($tables['users'] . ' supervisor', 'supervisor.id = sp.supervisor_user_id', 'left')
            ->where('u.deleted_at', null)
            ->groupBy(['u.id', 'u.username', 'u.active', 'i.secret', 'c.name', 'sp.campus_id', 'sp.supervisor_user_id', 'supervisor.username'])
            ->orderBy('u.username')
            ->get()
            ->getResultArray();

        // Get supervisors (Triads/ICT In-charge and MIT/MIS chairpersons)
        $supervisors = db_connect()->table($tables['users'] . ' u')
            ->select('u.id, u.username')
            ->join($tables['groups_users'] . ' gu', 'gu.user_id = u.id', 'inner')
            ->whereIn('gu.group', ['triads', 'mit_chairperson', 'mis_chairperson'])
            ->where('u.active', 1)
            ->where('u.deleted_at', null)
            ->orderBy('u.username')
            ->get()
            ->getResultArray();

        return ['users' => $users, 'campuses' => $this->campuses->alphabetical(), 'groups' => config('AuthGroups')->groups, 'supervisors' => $supervisors];
    }

    public function create(array $data): void
    {
        $campusId = $this->campusAssignment($data['group'], $data['campus_id']);
        $supervisorId = $this->supervisorAssignment($data['supervisor_user_id']);
        $user = new User(['username' => $data['username'], 'email' => $data['email'], 'password' => $data['password'], 'active' => true]);
        $this->assertPassword($data['password'], $user);

        $db = db_connect();
        $db->transBegin();
        try {
            $users = $this->userModel();
            $users->save($user);
            $createdUser = $users->findById($users->getInsertID());
            if ($createdUser === null) {
                throw new RuntimeException('The new staff user could not be loaded.');
            }
            $createdUser->addGroup($data['group']);
            $this->profiles->replaceCampusAndSupervisor((int) $createdUser->id, $campusId, $supervisorId);
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Staff account creation failed: {message}', ['message' => $exception->getMessage()]);
            throw new RuntimeException('The staff account could not be created. Please try again.');
        }
    }

    public function update(int $id, array $data): void
    {
        $user = $this->findUser($id);
        if ($id === (int) (auth()->id() ?? 0)) {
            $currentGroups = $user->getGroups() ?? [];
            if (! in_array($data['group'], $currentGroups, true)) {
                throw new RuntimeException('Use a separate administrator account to change your own access.');
            }
            if ((bool) (int) $data['active'] !== (bool) $user->active) {
                throw new RuntimeException('Use a separate administrator account to change your own access.');
            }
        }
        $this->assertUniqueCredentials($id, $data['username'], $data['email']);
        $campusId = $this->campusAssignment($data['group'], $data['campus_id']);
        $supervisorId = $this->supervisorAssignment($data['supervisor_user_id']);
        if ($data['password'] !== '') {
            $this->assertPassword($data['password'], $user);
            $user->password = $data['password'];
        }
        $user->username = $data['username'];
        $user->email = $data['email'];
        $user->active = (bool) (int) $data['active'];

        $db = db_connect();
        $db->transBegin();
        try {
            $this->userModel()->save($user);
            $user->syncGroups($data['group']);
            $this->profiles->replaceCampusAndSupervisor($id, $campusId, $supervisorId);
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Staff account update failed: {message}', ['message' => $exception->getMessage()]);
            throw new RuntimeException('The staff account could not be updated.');
        }
    }

    public function deletePermanently(int $id): void
    {
        $user = $this->findUser($id);
        $db = db_connect();
        $db->transBegin();
        try {
            $db->table('task_assignments')
                ->groupStart()
                    ->where('assigned_to_user_id', $id)
                    ->orWhere('assigned_by_user_id', $id)
                ->groupEnd()
                ->delete();
            $db->table('assignment_history')
                ->groupStart()
                    ->where('from_user_id', $id)
                    ->orWhere('to_user_id', $id)
                ->groupEnd()
                ->delete();
            $db->table('notifications')->where('user_id', $id)->delete();
            $db->table('status_logs')->where('user_id', $id)->delete();

            $db->table('staff_profiles')->where('supervisor_user_id', $id)->update(['supervisor_user_id' => null]);
            $db->table('staff_profiles')->where('user_id', $id)->delete();

            $db->table('repair_requests')->where('received_by_staff_id', $id)->update(['received_by_staff_id' => null]);
            $db->table('repair_requests')->where('assessed_by_staff_id', $id)->update(['assessed_by_staff_id' => null]);
            $db->table('reset_requests')->where('verified_by', $id)->update(['verified_by' => null]);
            $db->table('registration_links')->where('created_by', $id)->update(['created_by' => null]);
            $db->table('account_batches')->where('created_by', $id)->update(['created_by' => null]);

            if ($this->userModel()->delete($user->id, true) === false || $db->transStatus() === false) {
                throw new RuntimeException('The staff account deletion transaction failed.');
            }

            if ($db->transCommit() === false) {
                throw new RuntimeException('The staff account deletion could not be committed.');
            }
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Staff account deletion failed: {message}', ['message' => $exception->getMessage()]);
            throw new RuntimeException('The staff account and its related data could not be permanently deleted.');
        }
    }

    private function campusAssignment(string $group, string $campusValue): ?int
    {
        $campusId = $campusValue === '' ? null : (int) $campusValue;
        if (in_array($group, self::CAMPUS_SCOPED_GROUPS, true) && $campusId === null) {
            throw new RuntimeException('Registrar and Cashier accounts require a campus assignment.');
        }
        if ($campusId !== null && ! $this->campuses->exists($campusId)) {
            throw new RuntimeException('Choose a valid campus assignment.');
        }

        return $campusId;
    }

    private function supervisorAssignment(string $supervisorValue): ?int
    {
        $supervisorId = $supervisorValue === '' ? null : (int) $supervisorValue;
        if ($supervisorId !== null) {
            // Verify supervisor exists and is an ICT/department supervisor
            $tables = config('Auth')->tables;
            $validSupervisor = db_connect()->table($tables['users'] . ' u')
                ->join($tables['groups_users'] . ' gu', 'gu.user_id = u.id', 'inner')
                ->whereIn('gu.group', ['triads', 'mit_chairperson', 'mis_chairperson'])
                ->where('u.id', $supervisorId)
                ->where('u.active', 1)
                ->where('u.deleted_at', null)
                ->countAllResults();
            
            if ($validSupervisor === 0) {
                throw new RuntimeException('Choose a valid supervisor (Triads/ICT In-charge or MIT/MIS chairperson).');
            }
        }

        return $supervisorId;
    }

    private function assertPassword(string $password, User $user): void
    {
        $result = service('passwords')->check($password, $user);
        if (! $result->isOK()) {
            throw new RuntimeException($result->reason() ?? 'Choose a stronger password.');
        }
    }

    private function assertUniqueCredentials(int $id, string $username, string $email): void
    {
        $tables = config('Auth')->tables;
        $db = db_connect();
        $duplicateUsername = $db->table($tables['users'])->where('username', $username)->where('id !=', $id)->where('deleted_at', null)->countAllResults();
        $duplicateEmail = $db->table($tables['identities'])->where('type', 'email_password')->where('secret', $email)->where('user_id !=', $id)->countAllResults();
        if ($duplicateUsername || $duplicateEmail) {
            throw new RuntimeException('The username or email address is already in use.');
        }
    }

    private function findUser(int $id): User
    {
        $user = $this->userModel()->findById($id);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $user;
    }

    /** @return UserModel */
    private function userModel(): UserModel
    {
        return model(setting('Auth.userProvider'));
    }
}
