<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class StaffAccountLabelTest extends CIUnitTestCase
{
    public function testFormatsFullNameAndConfiguredRole(): void
    {
        $this->assertSame(
            'Jan Russel Penafiel (Technical Staff - ICT)',
            staff_account_label([
                'full_name' => 'Jan Russel Penafiel',
                'username' => 'jan.russel',
                'role' => 'technical_staff_ict',
            ])
        );
    }

    public function testFallsBackToUsernameAndMarksUnassignedAccounts(): void
    {
        $this->assertSame(
            'jan.russel (Unassigned)',
            staff_account_label(['username' => 'jan.russel'])
        );
    }

    public function testFormatsAssignedStaffNameAndRole(): void
    {
        $this->assertSame(
            'Jan Russel Penafiel (Technical Staff - ICT)',
            staff_account_label([
                'assigned_to_full_name' => 'Jan Russel Penafiel',
                'assigned_to_username' => 'jan.russel',
                'assigned_to_roles' => 'technical_staff_ict',
            ])
        );
    }

    public function testFormatsAssignedByNameAndRole(): void
    {
        $this->assertSame(
            'Jan Russel Penafiel (Technical Staff - ICT)',
            staff_account_label([
                'assigned_by_full_name' => 'Jan Russel Penafiel',
                'assigned_by_username' => 'jan.russel',
                'assigned_by_roles' => 'technical_staff_ict',
            ], 'assigned_by_')
        );
    }

    public function testFormatsSupervisorNameAndRole(): void
    {
        $this->assertSame(
            'Jan Russel Penafiel (Chief - ICT)',
            staff_account_label([
                'supervisor_full_name' => 'Jan Russel Penafiel',
                'supervisor_username' => 'jan.russel',
                'supervisor_roles' => 'chief_ict',
            ], 'supervisor_')
        );
    }

    public function testAbbreviatesLongRoleTitles(): void
    {
        $this->assertSame(
            'Jan Russel Penafiel (Chief - MIS, Chief - ICT, IS Analyst)',
            staff_account_label([
                'full_name' => 'Jan Russel Penafiel',
                'roles' => ['chief_mis', 'chief_ict', 'information_system_analyst'],
            ])
        );
    }
}
