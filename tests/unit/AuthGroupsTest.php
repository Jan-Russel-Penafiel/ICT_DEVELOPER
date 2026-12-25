<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\AuthGroups;

/**
 * @internal
 */
final class AuthGroupsTest extends CIUnitTestCase
{
    public function testChiefGroupsReplaceLegacyChairpersonGroupsAndHavePermissions(): void
    {
        $authGroups = new AuthGroups();
        $groupNames = array_keys($authGroups->groups);

        $this->assertContains('chief_ict', $groupNames);
        $this->assertContains('chief_mis', $groupNames);
        $this->assertContains('requester', $groupNames);
        $this->assertSame('requester', $authGroups->defaultGroup);
        $this->assertSame([], $authGroups->matrix['requester']);
        $this->assertSame([], array_intersect(
            ['registrar', 'cashier', 'admin', 'superadmin'],
            $groupNames
        ));
        $this->assertNotContains('mit_chairperson', $groupNames);
        $this->assertNotContains('mis_chairperson', $groupNames);
        $this->assertSame([], array_diff($groupNames, array_keys($authGroups->matrix)));

        foreach (['chief_ict', 'chief_mis'] as $chiefGroup) {
            $this->assertContains('tasks.assign', $authGroups->matrix[$chiefGroup]);
            $this->assertContains('staff.manage', $authGroups->matrix[$chiefGroup]);
        }
    }

    public function testIdStaffCanUpdateAssignedRepairsWithoutManagementOrDeletePermissions(): void
    {
        $authGroups = new AuthGroups();

        $this->assertContains('repairs.view', $authGroups->matrix['id_staff']);
        $this->assertContains('repairs.update', $authGroups->matrix['id_staff']);
        $this->assertNotContains('repairs.manage', $authGroups->matrix['id_staff']);
        $this->assertNotContains('repairs.delete', $authGroups->matrix['id_staff']);
    }

    public function testItOfficersShareAnalystQueueRoutesAndActions(): void
    {
        $routes = service('routes')->loadRoutes();
        $officerRoutes = [];
        $analystRoutes = [];

        foreach (['GET', 'POST'] as $method) {
            foreach (array_keys($routes->getRoutes($method)) as $path) {
                foreach ($routes->getFiltersForRoute($path, $method) as $filter) {
                    if (! str_starts_with($filter, 'group:')) {
                        continue;
                    }

                    $roles = explode(',', substr($filter, strlen('group:')));
                    if (in_array('it_officer', $roles, true)) {
                        $officerRoutes[] = $method . ' ' . $path;
                    }
                    if (in_array('information_system_analyst', $roles, true)) {
                        $analystRoutes[] = $method . ' ' . $path;
                    }
                }
            }
        }

        $this->assertSame($analystRoutes, $officerRoutes);
        foreach (['ids', 'replacements', 'accounts', 'resets', 'repairs', 'my-task'] as $page) {
            $this->assertContains('GET staff/' . $page, $officerRoutes);
        }
        $this->assertContains('POST staff/repairs/([0-9]+)/diagnosis', $officerRoutes);
        $this->assertNotContains('GET staff/users', $officerRoutes);
    }
}
