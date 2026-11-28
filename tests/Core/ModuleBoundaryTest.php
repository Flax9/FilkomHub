<?php

namespace Tests\Core;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Aturan modul: sebuah modul tidak boleh memakai kelas modul lain secara langsung.
 * Komunikasi hanya lewat App\Core\Contracts (interface dan event). Tidak butuh database.
 */
class ModuleBoundaryTest extends TestCase
{
    private const MODULES = ['Facility', 'Advisor', 'Portal'];

    public static function modules(): array
    {
        return array_combine(self::MODULES, array_map(fn ($m) => [$m], self::MODULES));
    }

    #[DataProvider('modules')]
    public function test_modul_tidak_mengimpor_modul_lain(string $module): void
    {
        $others = array_diff(self::MODULES, [$module]);
        $pattern = '/App\\\\Modules\\\\('.implode('|', $others).')\\\\/';
        $violations = [];

        foreach ($this->phpFiles(dirname(__DIR__, 2)."/app/Modules/{$module}") as $file) {
            if (preg_match($pattern, file_get_contents($file), $match)) {
                $violations[] = basename($file).' memakai App\\Modules\\'.$match[1];
            }
        }

        $this->assertSame([], $violations, "Modul {$module} melanggar batas modul.");
    }

    #[DataProvider('modules')]
    public function test_model_modul_memakai_schema_sendiri(string $module): void
    {
        $schema = strtolower($module);

        foreach ($this->phpFiles(dirname(__DIR__, 2)."/app/Modules/{$module}/Models") as $file) {
            $this->assertMatchesRegularExpression(
                "/protected \\\$table = '{$schema}\\./",
                file_get_contents($file),
                basename($file)." harus memakai \$table = '{$schema}.xxx'.",
            );
        }
    }

    /** @return list<string> */
    private function phpFiles(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }

        $files = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.php')) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
