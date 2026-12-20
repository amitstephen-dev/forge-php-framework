<?php
declare(strict_types=1);
namespace Forge\Security;
final class UploadGuard {
    public function store(array $file,string $privateDirectory,array $allowedMimeTypes,int $maxBytes=5242880): string {
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new \RuntimeException('Upload failed.');
        if(!is_uploaded_file($file['tmp_name']??'')) throw new \RuntimeException('Invalid uploaded file.');
        if(($file['size']??PHP_INT_MAX)>$maxBytes) throw new \RuntimeException('File is too large.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if(!in_array($mime,$allowedMimeTypes,true)) throw new \RuntimeException('File type is not allowed.');
        if(!is_dir($privateDirectory) && !mkdir($privateDirectory,0700,true) && !is_dir($privateDirectory)) throw new \RuntimeException('Private storage unavailable.');
        $ext=match($mime){'image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf',default=>'bin'};
        $name=bin2hex(random_bytes(20)).'.'.$ext;
        if(!move_uploaded_file($file['tmp_name'],$privateDirectory.'/'.$name)) throw new \RuntimeException('Could not store upload.');
        chmod($privateDirectory.'/'.$name,0600);
        return $name;
    }
}
