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
        $this->assertNotContains('mit_chairperson', $groupNames);
        $this->assertNotContains('mis_chairperson', $groupNames);
        $this->assertSame([], array_diff($groupNames, array_keys($authGroups->matrix)));

        foreach (['chief_ict', 'chief_mis'] as $chiefGroup) {
            $this->assertContains('tasks.assign', $authGroups->matrix[$chiefGroup]);
            $this->assertContains('staff.manage', $authGroups->matrix[$chiefGroup]);
        }
    }
}
