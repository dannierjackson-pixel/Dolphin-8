<?php

/**
 * Dolphin 8 - Small read-only MaxMind DB (.mmdb) reader for Traffic Stats.
 *
 * Reads GeoLite2, GeoIP2, DB-IP Lite and other MaxMind DB format files in pure
 * PHP. No lookup goes to the network. Only the fields Traffic Stats needs are
 * read from each record after decoding.
 */

if (!class_exists('BxTrafficGeoIpReader')) {

final class BxTrafficGeoIpReader
{
    const METADATA_MARKER = "\xab\xcd\xefMaxMind.com";
    const MAX_METADATA_SIZE = 131072;
    const MAX_VALUES = 65536;
    const MAX_DEPTH = 512;

    private $hFile = null;
    private string $sFile = '';
    private int $iFileSize = 0;
    private int $iNodeCount = 0;
    private int $iRecordSize = 0;
    private int $iNodeByteSize = 0;
    private int $iTreeSize = 0;
    private int $iIpVersion = 6;
    private int $iDataSectionStart = 0;
    private array $aMetadata = array();
    private string $sBuffer = '';
    private int $iBufferStart = 0;

    public function __construct(string $sFile)
    {
        $this->sFile = $sFile;
        if ($sFile === '' || !is_file($sFile) || !is_readable($sFile)) {
            throw new RuntimeException('GeoIP database file was not found or is not readable.');
        }
        $hFile = @fopen($sFile, 'rb');
        if ($hFile === false) {
            throw new RuntimeException('GeoIP database file could not be opened.');
        }
        $this->hFile = $hFile;
        $aStat = @fstat($hFile);
        $this->iFileSize = (int)($aStat['size'] ?? 0);
        if ($this->iFileSize < 64) {
            throw new RuntimeException('GeoIP database file is too small.');
        }
        $this->loadMetadata();
    }

    public function __destruct()
    {
        if (is_resource($this->hFile)) {
            @fclose($this->hFile);
        }
        $this->hFile = null;
    }

    public function getMetadata(): array
    {
        return $this->aMetadata;
    }

    public function getDescription(): string
    {
        $aDesc = $this->aMetadata['description'] ?? array();
        if (is_array($aDesc)) {
            foreach (array('en', 'en-US') as $sKey) {
                if (!empty($aDesc[$sKey]) && is_string($aDesc[$sKey])) {
                    return $aDesc[$sKey];
                }
            }
            foreach ($aDesc as $sValue) {
                if (is_string($sValue) && $sValue !== '') {
                    return $sValue;
                }
            }
        }
        return (string)($this->aMetadata['database_type'] ?? '');
    }

    /**
     * Return the raw data record for an IP address, or null when it is not found.
     */
    public function lookup(string $sIp): ?array
    {
        $sBinary = @inet_pton($sIp);
        if ($sBinary === false) {
            return null;
        }
        if ($this->iIpVersion === 4) {
            if (strlen($sBinary) === 16) {
                if (substr($sBinary, 0, 12) !== "\0\0\0\0\0\0\0\0\0\0\xff\xff") {
                    return null;
                }
                $sBinary = substr($sBinary, 12);
            }
        } elseif (strlen($sBinary) === 4) {
            // IPv4 addresses sit in the low 32 bits of the IPv6 tree (::/96).
            $sBinary = str_repeat("\0", 12) . $sBinary;
        }

        $iBitCount = strlen($sBinary) * 8;
        $iNode = 0;
        for ($iBit = 0; $iBit < $iBitCount; $iBit++) {
            if ($iNode >= $this->iNodeCount) {
                break;
            }
            $iByte = ord($sBinary[$iBit >> 3]);
            $iBitValue = ($iByte >> (7 - ($iBit & 7))) & 1;
            $iNode = $this->readNode($iNode, $iBitValue);
            if ($iNode === $this->iNodeCount) {
                return null;
            }
        }
        if ($iNode <= $this->iNodeCount) {
            return null;
        }

        $iOffset = $iNode - $this->iNodeCount + $this->iTreeSize;
        if ($iOffset < $this->iDataSectionStart || $iOffset >= $this->iFileSize) {
            return null;
        }
        $iValues = 0;
        $aRecord = $this->decodeField($iOffset, $this->iDataSectionStart, $iValues, 0);
        return is_array($aRecord) ? $aRecord : null;
    }

    private function loadMetadata(): void
    {
        $iReadSize = min(self::MAX_METADATA_SIZE, $this->iFileSize);
        $sTail = $this->readRaw($this->iFileSize - $iReadSize, $iReadSize);
        $iPos = strrpos($sTail, self::METADATA_MARKER);
        if ($iPos === false) {
            throw new RuntimeException('File is not a MaxMind DB (.mmdb) database.');
        }
        $iMetadataStart = ($this->iFileSize - $iReadSize) + $iPos + strlen(self::METADATA_MARKER);
        $iOffset = $iMetadataStart;
        $iValues = 0;
        $aMeta = $this->decodeField($iOffset, $iMetadataStart, $iValues, 0);
        if (!is_array($aMeta)) {
            throw new RuntimeException('GeoIP database metadata is invalid.');
        }

        $iNodeCount = (int)($aMeta['node_count'] ?? 0);
        $iRecordSize = (int)($aMeta['record_size'] ?? 0);
        $iIpVersion = (int)($aMeta['ip_version'] ?? 0);
        $iMajor = (int)($aMeta['binary_format_major_version'] ?? 0);
        if ($iNodeCount < 1 || !in_array($iRecordSize, array(24, 28, 32), true)
            || !in_array($iIpVersion, array(4, 6), true) || $iMajor !== 2) {
            throw new RuntimeException('GeoIP database metadata is not supported.');
        }

        $this->aMetadata = $aMeta;
        $this->iNodeCount = $iNodeCount;
        $this->iRecordSize = $iRecordSize;
        $this->iIpVersion = $iIpVersion;
        $this->iNodeByteSize = intdiv($iRecordSize * 2, 8);
        $this->iTreeSize = $this->iNodeByteSize * $iNodeCount;
        $this->iDataSectionStart = $this->iTreeSize + 16;
        if ($this->iDataSectionStart >= $this->iFileSize) {
            throw new RuntimeException('GeoIP database is incomplete.');
        }
    }

    private function readNode(int $iNode, int $iBit): int
    {
        $s = $this->readBytes($iNode * $this->iNodeByteSize, $this->iNodeByteSize);
        if ($this->iRecordSize === 24) {
            if ($iBit === 0) {
                return (ord($s[0]) << 16) | (ord($s[1]) << 8) | ord($s[2]);
            }
            return (ord($s[3]) << 16) | (ord($s[4]) << 8) | ord($s[5]);
        }
        if ($this->iRecordSize === 28) {
            if ($iBit === 0) {
                return ((ord($s[3]) & 0xF0) << 20) | (ord($s[0]) << 16) | (ord($s[1]) << 8) | ord($s[2]);
            }
            return ((ord($s[3]) & 0x0F) << 24) | (ord($s[4]) << 16) | (ord($s[5]) << 8) | ord($s[6]);
        }
        if ($iBit === 0) {
            return (ord($s[0]) << 24) | (ord($s[1]) << 16) | (ord($s[2]) << 8) | ord($s[3]);
        }
        return (ord($s[4]) << 24) | (ord($s[5]) << 16) | (ord($s[6]) << 8) | ord($s[7]);
    }

    private function decodeField(int &$iOffset, int $iPointerBase, int &$iValues, int $iDepth)
    {
        if (++$iValues > self::MAX_VALUES || $iDepth > self::MAX_DEPTH) {
            throw new RuntimeException('GeoIP data record is too large or too nested.');
        }
        $iCtrl = ord($this->readBytes($iOffset, 1));
        $iOffset++;
        $iType = ($iCtrl >> 5) & 0x07;

        if ($iType === 1) {
            $iPointerSize = ($iCtrl >> 3) & 0x03;
            $iPointer = $iCtrl & 0x07;
            if ($iPointerSize === 0) {
                $iPointer = ($iPointer << 8) | ord($this->readBytes($iOffset, 1));
                $iOffset += 1;
            } elseif ($iPointerSize === 1) {
                $iPointer = (($iPointer << 16) | $this->readUint($iOffset, 2)) + 2048;
                $iOffset += 2;
            } elseif ($iPointerSize === 2) {
                $iPointer = (($iPointer << 24) | $this->readUint($iOffset, 3)) + 526336;
                $iOffset += 3;
            } else {
                $iPointer = $this->readUint($iOffset, 4);
                $iOffset += 4;
            }
            $iTarget = $iPointerBase + $iPointer;
            if ($iTarget < 0 || $iTarget >= $this->iFileSize) {
                throw new RuntimeException('GeoIP data pointer is out of range.');
            }
            return $this->decodeField($iTarget, $iPointerBase, $iValues, $iDepth + 1);
        }

        if ($iType === 0) {
            $iType = ord($this->readBytes($iOffset, 1)) + 7;
            $iOffset++;
        }

        $iSize = $iCtrl & 0x1F;
        if ($iSize >= 29) {
            if ($iSize === 29) {
                $iSize = 29 + ord($this->readBytes($iOffset, 1));
                $iOffset += 1;
            } elseif ($iSize === 30) {
                $iSize = 285 + $this->readUint($iOffset, 2);
                $iOffset += 2;
            } else {
                $iSize = 65821 + $this->readUint($iOffset, 3);
                $iOffset += 3;
            }
        }

        switch ($iType) {
            case 2: // UTF-8 string
            case 4: // bytes
                if ($iSize > 4194304) {
                    throw new RuntimeException('GeoIP string is too large.');
                }
                $sValue = $this->readBytes($iOffset, $iSize);
                $iOffset += $iSize;
                return $sValue;
            case 3: // double
                $sValue = $this->readBytes($iOffset, 8);
                $iOffset += 8;
                $aUnpack = unpack('E', $sValue);
                return $aUnpack[1] ?? 0.0;
            case 5: // uint16
            case 6: // uint32
            case 8: // int32
            case 9: // uint64
            case 10: // uint128
                if ($iSize > 16) {
                    throw new RuntimeException('GeoIP integer is too large.');
                }
                $sValue = $iSize > 0 ? $this->readBytes($iOffset, $iSize) : '';
                $iOffset += $iSize;
                $iValue = 0;
                for ($i = 0; $i < $iSize; $i++) {
                    $iValue = ($iValue << 8) | ord($sValue[$i]);
                }
                if ($iType === 8 && $iSize === 4 && $iValue >= 0x80000000) {
                    $iValue -= 0x100000000;
                }
                return $iValue;
            case 7: // map
                if ($iSize > self::MAX_VALUES) {
                    throw new RuntimeException('GeoIP map is too large.');
                }
                $aMap = array();
                for ($i = 0; $i < $iSize; $i++) {
                    $sKey = $this->decodeField($iOffset, $iPointerBase, $iValues, $iDepth + 1);
                    $mValue = $this->decodeField($iOffset, $iPointerBase, $iValues, $iDepth + 1);
                    if (is_string($sKey)) {
                        $aMap[$sKey] = $mValue;
                    }
                }
                return $aMap;
            case 11: // array
                if ($iSize > self::MAX_VALUES) {
                    throw new RuntimeException('GeoIP array is too large.');
                }
                $aList = array();
                for ($i = 0; $i < $iSize; $i++) {
                    $aList[] = $this->decodeField($iOffset, $iPointerBase, $iValues, $iDepth + 1);
                }
                return $aList;
            case 14: // boolean
                return $iSize !== 0;
            case 15: // float
                $sValue = $this->readBytes($iOffset, 4);
                $iOffset += 4;
                $aUnpack = unpack('G', $sValue);
                return $aUnpack[1] ?? 0.0;
            default:
                throw new RuntimeException('GeoIP data type is not supported.');
        }
    }

    private function readUint(int $iOffset, int $iLen): int
    {
        $s = $this->readBytes($iOffset, $iLen);
        $iValue = 0;
        for ($i = 0; $i < $iLen; $i++) {
            $iValue = ($iValue << 8) | ord($s[$i]);
        }
        return $iValue;
    }

    private function readBytes(int $iOffset, int $iLen): string
    {
        if ($iLen <= 0) {
            return '';
        }
        if ($iOffset < 0 || $iOffset + $iLen > $this->iFileSize) {
            throw new RuntimeException('GeoIP database read is out of range.');
        }
        $iBufferEnd = $this->iBufferStart + strlen($this->sBuffer);
        if ($this->sBuffer !== '' && $iOffset >= $this->iBufferStart && $iOffset + $iLen <= $iBufferEnd) {
            return substr($this->sBuffer, $iOffset - $this->iBufferStart, $iLen);
        }
        $iBlockLen = max(4096, $iLen);
        if ($iOffset + $iBlockLen > $this->iFileSize) {
            $iBlockLen = $this->iFileSize - $iOffset;
        }
        $sData = $this->readRaw($iOffset, $iBlockLen);
        $this->iBufferStart = $iOffset;
        $this->sBuffer = $sData;
        return substr($sData, 0, $iLen);
    }

    private function readRaw(int $iOffset, int $iLen): string
    {
        if (@fseek($this->hFile, $iOffset) !== 0) {
            throw new RuntimeException('GeoIP database file could not be read.');
        }
        $sData = '';
        while (strlen($sData) < $iLen && !feof($this->hFile)) {
            $sChunk = @fread($this->hFile, $iLen - strlen($sData));
            if ($sChunk === false || $sChunk === '') {
                break;
            }
            $sData .= $sChunk;
        }
        if (strlen($sData) < $iLen) {
            throw new RuntimeException('GeoIP database file ended early.');
        }
        return $sData;
    }
}

}
