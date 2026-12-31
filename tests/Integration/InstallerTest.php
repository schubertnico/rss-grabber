<?php

declare(strict_types=1);

namespace RssGrabber\Tests\Integration;

use PHPUnit\Framework\TestCase;
use mysqli;
use mysqli_result;

/**
 * Die Installationsroutine darf vorhandene Feeds nicht anfassen: Beim Umstieg
 * von der Version 2.0 rät die Anleitung ausdrücklich zu einem erneuten Aufruf.
 */
final class InstallerTest extends TestCase
{
    private const DATENBANK = 'rss_grabber_install_test';

    private mysqli $link;
    private string $host;
    private string $ordner;

    protected function setUp(): void
    {
        mysqli_report(MYSQLI_REPORT_OFF);
        $this->host = getenv('RSSG_DB_HOST') ?: 'db';
        $link = @mysqli_connect($this->host, 'root', 'root');
        if (!$link instanceof mysqli) {
            self::markTestSkipped('Test-Datenbank (' . $this->host . ') nicht erreichbar.');
        }
        $this->link = $link;
        mysqli_query($link, 'DROP DATABASE IF EXISTS `' . self::DATENBANK . '`');
        mysqli_query($link, 'CREATE DATABASE `' . self::DATENBANK . '` CHARACTER SET utf8mb4');
        mysqli_select_db($link, self::DATENBANK);

        // Kopie, weil die Routine ../inc/config.php überschreibt.
        $this->ordner = sys_get_temp_dir() . '/rssg-install-' . bin2hex(random_bytes(6));
        mkdir($this->ordner . '/install', 0777, true);
        mkdir($this->ordner . '/inc');
        copy(RSSG_ROOT . '/install/index.php', $this->ordner . '/install/index.php');
    }

    protected function tearDown(): void
    {
        if (!isset($this->link)) {
            return;
        }
        mysqli_query($this->link, 'DROP DATABASE IF EXISTS `' . self::DATENBANK . '`');
        mysqli_close($this->link);
        foreach (['/inc/config.php', '/install/index.php'] as $datei) {
            @unlink($this->ordner . $datei);
        }
        rmdir($this->ordner . '/inc');
        rmdir($this->ordner . '/install');
        rmdir($this->ordner);
    }

    public function testLeereDatenbankBekommtBeispielFeeds(): void
    {
        self::assertStringContainsString('Installation ist fertig', $this->installiere());
        self::assertSame(['1', '2', '3'], $this->spalte('SELECT `id` FROM `feeds` ORDER BY `id`'));
        self::assertFileExists($this->ordner . '/inc/config.php');
    }

    public function testErneuterAufrufBehaeltFeedsUndBeitraege(): void
    {
        $this->installiere();
        mysqli_query($this->link, 'DELETE FROM `feeds`');
        mysqli_query($this->link, "INSERT INTO `feeds` VALUES (7, 'https://a.example/f.xml', 'https://a.example/', 2, 123, 'ok')");
        mysqli_query($this->link, "INSERT INTO `feeds_post` VALUES (1, 7, '2022-12-12 10:00:00', 'https://a.example/1', 'Beitrag', 'Text')");

        self::assertStringContainsString('Installation ist fertig', $this->installiere());
        self::assertSame(
            ['7|https://a.example/f.xml|2|123'],
            $this->spalte("SELECT CONCAT_WS('|', `id`, `feed_url`, `check`, `last_check`) FROM `feeds`"),
        );
        self::assertSame(['7'], $this->spalte('SELECT `feeds_id` FROM `feeds_post`'));
    }

    /** Führt die Routine wie nach dem Absenden des Formulars in einem eigenen PHP-Prozess aus. */
    private function installiere(): string
    {
        $eingaben = var_export([
            'senden' => '1', 'db_host' => $this->host, 'db_datenbank' => self::DATENBANK,
            'db_user' => 'root', 'db_passwort' => 'root', 'anzahl_grabber_pro_lauf' => '10',
            'anz_anzeige' => '25', 'max_laege_description' => '250', 'iso_to_utf' => '1',
        ], true);
        $code = 'chdir(' . var_export($this->ordner . '/install', true) . '); $_POST = ' . $eingaben . "; include 'index.php';";

        return (string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code));
    }

    /** @return list<string> */
    private function spalte(string $sql): array
    {
        $ergebnis = mysqli_query($this->link, $sql);
        self::assertInstanceOf(mysqli_result::class, $ergebnis);

        return array_map(
            static fn (array $zeile): string => (string) $zeile[0],
            mysqli_fetch_all($ergebnis, MYSQLI_NUM),
        );
    }
}
