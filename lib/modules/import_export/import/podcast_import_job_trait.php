<?php

namespace Podlove\Modules\ImportExport\Import;

use Podlove\Modules\ImportExport\Export\PodcastExporter;
use Podlove\Modules\ImportExport\PrivateFiles;

trait PodcastImportJobTrait
{
    protected $xml;

    private function setupXml()
    {
        $handle = PrivateFiles::openImport('podlove_import_file');
        $decompressed = stream_get_contents($handle);
        gzclose($handle);

        $this->xml = simplexml_load_string($decompressed);
        $this->xml->registerXPathNamespace('wpe', PodcastExporter::XML_NAMESPACE);
    }

    private static function escape($value)
    {
        global $wpdb;
        $wpdb->escape_by_ref($value);

        return $value;
    }
}
