<?php

use WpAddon\Backup\Restorer;

describe('Backup restorer', function () {
    function makeRestorer(): Restorer
    {
        $db = new class
        {
            public string $prefix = 'wp_';
        };

        return new Restorer($db);
    }

    function openTempDump(string $sql): array
    {
        $path = tempnam(sys_get_temp_dir(), 'wp_addon_dump_') . '.sql';
        file_put_contents($path, $sql);

        $restorer = makeRestorer();
        $restorer->open($path);

        return [$restorer, $path];
    }

    it('keeps block comment markers inside string literals', function () {
        $restorer = makeRestorer();

        $sql = 'INSERT INTO `wp_posts` (`ID`, `post_content`) VALUES '
            . "(1,'body { /* CSS comment */ color: red; }'),"
            . "(2,'plain');";

        $stripped = $restorer->strip_comments($sql);

        expect($stripped)->toContain('/* CSS comment */');
        expect($restorer->count_value_tuples(substr($stripped, strpos($stripped, 'VALUES') + 7)))
            ->toBe(2);
    });

    it('strips real SQL comments outside string literals', function () {
        $restorer = makeRestorer();

        $sql = "-- table data\n"
            . "INSERT INTO `wp_posts` (`ID`, `post_content`) VALUES (1,'it''s #1'), /* keep rows */ (2,'ok');\n"
            . "# trailing comment\n";

        $stripped = $restorer->strip_comments($sql);

        expect($stripped)->not->toContain('-- table data');
        expect($stripped)->not->toContain('# trailing comment');
        expect($stripped)->not->toContain('/* keep rows */');
        expect($stripped)->toContain("'it''s #1'");
        expect($stripped)->toContain("(2,'ok')");
    });

    it('preserves MySQL executable comments', function () {
        $restorer = makeRestorer();

        $sql = '/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;';

        expect($restorer->strip_comments($sql))
            ->toBe('/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;');
    });

    it('does not lose rows when post content contains comment markers', function () {
        $rows = [];

        foreach (range(1, 20) as $id) {
            $content = $id % 2 === 0
                ? "/* open marker in post {$id}"
                : "close marker in post {$id} */";
            $rows[] = "({$id},'{$content}')";
        }

        $values = implode(',', $rows);
        $sql = "-- Woo2iiko WordPress database backup\n"
            . "-- Prefix: wp_\n\n"
            . "INSERT INTO `wp_posts` (`ID`, `post_content`) VALUES {$values};\n";

        [$restorer, $path] = openTempDump($sql);

        try {
            $statements = iterator_to_array($restorer->read_statements(), false);
            $total = 0;

            foreach ($statements as $statement) {
                $valuesPos = stripos($statement, 'VALUES');

                if ($valuesPos !== false) {
                    $total += $restorer->count_value_tuples(substr($statement, $valuesPos + 7));
                }
            }

            expect($total)->toBe(20);
        } finally {
            $restorer->close();
            unlink($path);
        }
    });

    it('splits statements at semicolons inside post content correctly', function () {
        $sql = "-- Prefix: wp_\n"
            . "INSERT INTO `wp_posts` (`ID`, `post_content`) VALUES (1,'a;b'),(2,'c;d');\n"
            . "INSERT INTO `wp_posts` (`ID`, `post_content`) VALUES (3,'e;f');\n";

        [$restorer, $path] = openTempDump($sql);

        try {
            $statements = array_values(array_filter(
                iterator_to_array($restorer->read_statements(), false),
                static fn (string $statement): bool => stripos(ltrim($statement), 'INSERT') === 0,
            ));

            expect($statements)->toHaveCount(2);

            $total = 0;

            foreach ($statements as $statement) {
                $valuesPos = stripos($statement, 'VALUES');
                $total += $restorer->count_value_tuples(substr($statement, $valuesPos + 7));
            }

            expect($total)->toBe(3);
        } finally {
            $restorer->close();
            unlink($path);
        }
    });
});
