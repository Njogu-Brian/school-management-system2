<?php

namespace App\Support\Xls;

/**
 * Repairs the OLE2 (compound file) container of an .xls workbook written by
 * PhpSpreadsheet's BIFF8 writer.
 *
 * PhpSpreadsheet 1.x bundles the PEAR OLE writer, which chains every big-block
 * stream into one contiguous FAT run. When the workbook is larger than 4 KB the
 * root small-data stream (SSCS) ends up linked into the Workbook stream, so the
 * FAT is inconsistent and Excel / strict readers report the file as corrupt.
 *
 * This class extracts the BIFF "Workbook" stream and writes a minimal, spec-correct
 * compound file around it (root entry + Workbook entry only). Excel does not require
 * the optional SummaryInformation streams, so they are intentionally omitted.
 */
final class XlsCompoundFileRewriter
{
    private const SECTOR_SIZE = 512;

    private const MINI_STREAM_CUTOFF = 4096;

    private const ENDOFCHAIN = 0xFFFFFFFE;

    private const FREESECT = 0xFFFFFFFF;

    private const FATSECT = 0xFFFFFFFD;

    private const NOSTREAM = 0xFFFFFFFF;

    /**
     * Rewrap an .xls file in a spec-correct compound file. Returns the original bytes
     * if the workbook stream cannot be extracted (so the caller never loses data).
     */
    public static function repair(string $xls): string
    {
        $biff = self::extractWorkbookStream($xls);
        if ($biff === null) {
            return $xls;
        }

        return self::build($biff) ?? $xls;
    }

    /**
     * Extract the BIFF workbook stream from a compound file.
     */
    public static function extractWorkbookStream(string $xls): ?string
    {
        if (strlen($xls) < 512 || substr($xls, 0, 8) !== "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1") {
            return null;
        }

        $sectorShift = unpack('v', substr($xls, 30, 2))[1];
        $sectorSize = 1 << $sectorShift;
        $numFatSectors = unpack('V', substr($xls, 44, 4))[1];
        $dirStart = unpack('V', substr($xls, 48, 4))[1];
        $difatStart = unpack('V', substr($xls, 68, 4))[1];
        $numDifatSectors = unpack('V', substr($xls, 72, 4))[1];

        $fatSectors = [];
        for ($i = 0; $i < 109; $i++) {
            $sid = unpack('V', substr($xls, 76 + 4 * $i, 4))[1];
            if ($sid < 0xFFFFFFFA) {
                $fatSectors[] = $sid;
            }
        }

        $difat = $difatStart;
        for ($k = 0; $k < $numDifatSectors && $difat < 0xFFFFFFFA; $k++) {
            $sector = self::sectorBytes($xls, $difat, $sectorSize);
            $entries = unpack('V*', $sector);
            $count = intdiv($sectorSize, 4) - 1;
            for ($i = 1; $i <= $count; $i++) {
                if ($entries[$i] < 0xFFFFFFFA) {
                    $fatSectors[] = $entries[$i];
                }
            }
            $difat = $entries[$count + 1];
        }

        $fatSectors = array_slice($fatSectors, 0, $numFatSectors);
        $fat = [];
        foreach ($fatSectors as $sid) {
            $fat = array_merge($fat, array_values(unpack('V*', self::sectorBytes($xls, $sid, $sectorSize))));
        }

        $dirBytes = self::readChain($xls, $fat, $dirStart, $sectorSize);
        for ($offset = 0; $offset + 128 <= strlen($dirBytes); $offset += 128) {
            $nameLength = unpack('v', substr($dirBytes, $offset + 64, 2))[1];
            if ($nameLength < 2) {
                continue;
            }
            $name = mb_convert_encoding(substr($dirBytes, $offset, $nameLength - 2), 'UTF-8', 'UTF-16LE');
            if ($name !== 'Workbook' && $name !== 'Book') {
                continue;
            }
            $start = unpack('V', substr($dirBytes, $offset + 116, 4))[1];
            $size = unpack('V', substr($dirBytes, $offset + 120, 4))[1];

            $stream = self::readChain($xls, $fat, $start, $sectorSize);

            return substr($stream, 0, $size);
        }

        return null;
    }

    /**
     * Build a compound file holding one stream (the workbook). Returns null when the
     * stream is too small for the regular-sector layout (below the 4 KB cutoff) or too
     * large for the header-only FAT index.
     */
    public static function build(string $workbook): ?string
    {
        $size = strlen($workbook);
        if ($size < self::MINI_STREAM_CUTOFF) {
            return null;
        }

        $sector = self::SECTOR_SIZE;
        $dataSectors = intdiv($size + $sector - 1, $sector);
        $dirSectors = 1;
        $entriesPerFatSector = intdiv($sector, 4);

        $fatSectorCount = 1;
        while ($fatSectorCount * $entriesPerFatSector < $dataSectors + $dirSectors + $fatSectorCount) {
            $fatSectorCount++;
        }
        if ($fatSectorCount > 109) {
            return null;
        }

        $dirSid = $dataSectors;
        $firstFatSid = $dataSectors + $dirSectors;
        $totalFatEntries = $fatSectorCount * $entriesPerFatSector;

        $fat = array_fill(0, $totalFatEntries, self::FREESECT);
        for ($i = 0; $i < $dataSectors; $i++) {
            $fat[$i] = $i + 1 < $dataSectors ? $i + 1 : self::ENDOFCHAIN;
        }
        $fat[$dirSid] = self::ENDOFCHAIN;
        for ($j = 0; $j < $fatSectorCount; $j++) {
            $fat[$firstFatSid + $j] = self::FATSECT;
        }

        // Header
        $header = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1"
            .str_repeat("\x00", 16)
            .pack('v', 0x003E)
            .pack('v', 0x0003)
            .pack('v', 0xFFFE)
            .pack('v', 9)
            .pack('v', 6)
            .str_repeat("\x00", 6)
            .pack('V', 0)
            .pack('V', $fatSectorCount)
            .pack('V', $dirSid)
            .pack('V', 0)
            .pack('V', self::MINI_STREAM_CUTOFF)
            .pack('V', self::ENDOFCHAIN)
            .pack('V', 0)
            .pack('V', self::ENDOFCHAIN)
            .pack('V', 0);
        for ($i = 0; $i < 109; $i++) {
            $header .= pack('V', $i < $fatSectorCount ? $firstFatSid + $i : self::FREESECT);
        }

        // Directory: root entry (sid 0) and workbook stream entry (sid 1)
        $dir = self::directoryEntry('Root Entry', 5, self::NOSTREAM, self::NOSTREAM, 1, self::ENDOFCHAIN, 0)
            .self::directoryEntry('Workbook', 2, self::NOSTREAM, self::NOSTREAM, self::NOSTREAM, 0, $size);
        $dir .= str_repeat(
            self::directoryEntry('', 0, self::NOSTREAM, self::NOSTREAM, self::NOSTREAM, 0, 0),
            ($sector / 128) - 2
        );

        $fatBytes = '';
        foreach ($fat as $entry) {
            $fatBytes .= pack('V', $entry);
        }

        $body = $workbook.str_repeat("\x00", $dataSectors * $sector - $size)
            .$dir
            .$fatBytes;

        return $header.$body;
    }

    private static function directoryEntry(string $name, int $type, int $left, int $right, int $child, int $start, int $size): string
    {
        $nameBytes = '';
        if ($name !== '') {
            $nameBytes = mb_convert_encoding($name, 'UTF-16LE', 'UTF-8')."\x00\x00";
        }
        $nameBytes = str_pad($nameBytes, 64, "\x00");

        return $nameBytes
            .pack('v', $name === '' ? 0 : strlen($name) * 2 + 2)
            .chr($type)
            .chr(1)
            .pack('V', $left)
            .pack('V', $right)
            .pack('V', $child)
            .str_repeat("\x00", 16)
            .pack('V', 0)
            .str_repeat("\x00", 16)
            .pack('V', $start)
            .pack('V', $size)
            .pack('V', 0);
    }

    private static function sectorBytes(string $xls, int $sid, int $sectorSize): string
    {
        return substr($xls, ($sid + 1) * $sectorSize, $sectorSize);
    }

    /**
     * @param  array<int, int>  $fat
     */
    private static function readChain(string $xls, array $fat, int $start, int $sectorSize): string
    {
        $out = '';
        $sid = $start;
        $guard = 0;
        while ($sid < 0xFFFFFFFA && isset($fat[$sid]) && $guard++ < 1000000) {
            $out .= self::sectorBytes($xls, $sid, $sectorSize);
            $sid = $fat[$sid];
        }

        return $out;
    }
}
