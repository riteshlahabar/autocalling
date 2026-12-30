<?php
namespace App\Services;

use Google_Client;
use Google_Service_Drive;

class GoogleDriveService {
  protected Google_Service_Drive $drive;
  public function __construct(?string $cred=null) {
    $c = new Google_Client();
    $c->setApplicationName('Dialer Drive');
    $c->setScopes([Google_Service_Drive::DRIVE_METADATA_READONLY]);
    $credPath = $cred ?: base_path(env('GOOGLE_SA_CREDENTIALS', 'storage/app/google/credentials.json'));

if (!file_exists($credPath)) {
    throw new \Exception("Google credentials file not found: {$credPath}");
}

if (is_dir($credPath)) {
    throw new \Exception("Google credentials path is a directory, not a file: {$credPath}");
}

$c->setAuthConfig($credPath);

    $c->setAccessType('offline');
    $this->drive = new Google_Service_Drive($c);
  }
  public function listSpreadsheets(int $pageSize=50, ?string $pageToken=null): array {
    $q = "mimeType='application/vnd.google-apps.spreadsheet' and trashed=false";
    $ownerEmail = trim((string) env('GOOGLE_DRIVE_OWNER_EMAIL', ''));

    if ($ownerEmail !== '') {
      $q .= " and '{$ownerEmail}' in owners";
    }

    $res = $this->drive->files->listFiles([
      'q'=>$q,
      'fields'=>'nextPageToken, files(id,name)',
      'pageSize'=>$pageSize,
      'pageToken'=>$pageToken,
      'orderBy'=>'name',
      'supportsAllDrives'=>true,
      'includeItemsFromAllDrives'=>true,
    ]);
    return [
      'files'=>array_map(fn($f)=>['id'=>$f->getId(),'name'=>$f->getName()], $res->getFiles()??[]),
      'nextPageToken'=>$res->getNextPageToken(),
    ];
  }
}
