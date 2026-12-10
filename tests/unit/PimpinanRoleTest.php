<?php

use App\Libraries\PimpinanRole;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PimpinanRoleTest extends CIUnitTestCase
{
    public function testRoleMapsToOfficialSignatureDestination(): void
    {
        $this->assertSame('Kajur', PimpinanRole::targetName('kajur'));
        $this->assertSame('Sekjur', PimpinanRole::targetName('sekjur'));
        $this->assertSame('KPS SIB', PimpinanRole::targetName('kps_sib'));
        $this->assertSame('KPS TI', PimpinanRole::targetName('kps_ti'));
        $this->assertNull(PimpinanRole::targetName('admin'));
    }

}
