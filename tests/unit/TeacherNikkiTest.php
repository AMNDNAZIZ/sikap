<?php
// Standar skill functional-testing.

use App\Database\Migrations\AddNikkiToTeachers;
use App\Models\TeacherModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class TeacherNikkiTest extends CIUnitTestCase
{
    public function testMigrationAndEmploymentChanges(): void
    {
        require_once APPPATH . 'Database/Migrations/2026-12-28-000001_AddNikkiToTeachers.php';
        $db = Database::connect('tests', false);
        self::assertSame(':memory:', $db->getDatabase());
        $forge = Database::forge($db);
        $forge->addField([
            'id' => ['type' => 'INTEGER', 'auto_increment' => true],
            'nip' => ['type' => 'TEXT'],
            'employment_status' => ['type' => 'TEXT'],
            'created_at' => ['type' => 'TEXT'],
            'updated_at' => ['type' => 'TEXT'],
        ]);
        $forge->addKey('id', true);
        $forge->createTable('teachers');
        $model = new TeacherModel($db);
        $id = $model->insert(['nip' => '123', 'employment_status' => 'PNS']);
        $migration = new AddNikkiToTeachers($forge);
        $migration->up();
        $migration->up();
        self::assertNull($model->find($id)['nikki']);
        $model->update($id, TeacherModel::employmentFields(' kki ', ' 001234 '));
        $model->update($id, TeacherModel::employmentFields('KKI', '', true));
        $model->update($id, TeacherModel::employmentFields('PPPK', '999'));
        self::assertSame('001234', $model->find($id)['nikki']);
        self::assertSame('123', $model->find($id)['nip']);
        $model->update($id, TeacherModel::employmentFields('KKI', ''));
        self::assertNull($model->find($id)['nikki']);
        $second = $model->insert(['nip' => '', ...TeacherModel::employmentFields('KKI', '00012')]);
        self::assertSame('00012', $model->find($second)['nikki']);
        $migration->down();
        self::assertArrayNotHasKey('nikki', $model->find($id));
    }

    public function testImportsAndLimits(): void
    {
        self::assertSame([], TeacherModel::employmentFields(null, null, true));
        self::assertSame('0', TeacherModel::employmentFields('KKI', '0', true)['nikki']);
        $number = str_repeat('0', 50);
        self::assertSame($number, TeacherModel::employmentFields('KKI', $number)['nikki']);
        $this->expectException(InvalidArgumentException::class);
        TeacherModel::employmentFields('KKI', $number . '1');
    }

    public function testForm(): void
    {
        foreach (['KKI', 'PNS', ''] as $status) {
            $teacher = ['employment_status' => $status, 'nikki' => '001"23'];
            ob_start();
            include APPPATH . 'Views/admin/teachers/_employment.php';
            $html = ob_get_clean();
            self::assertStringContainsString('value="KKI"', $html);
            self::assertStringContainsString('001&quot;23', $html);
            self::assertSame($status !== 'KKI', str_contains($html, 'id="nikki-group" hidden'));
            self::assertSame($status !== 'KKI', str_contains($html, ' disabled'));
        }
    }
}
