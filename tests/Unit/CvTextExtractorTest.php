<?php

use App\Services\CvTextExtractor;
use ZipArchive;

test('it extracts text from a docx document', function () {
    $path = tempnam(sys_get_temp_dir(), 'cv-docx-');
    $archive = new ZipArchive;
    $archive->open($path, ZipArchive::OVERWRITE);
    $archive->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>PHP Developer Cikarang</w:t></w:r></w:p></w:body></w:document>');
    $archive->close();

    $text = (new CvTextExtractor)->extract(
        $path,
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    );

    expect($text)->toContain('PHP Developer Cikarang');

    unlink($path);
});
