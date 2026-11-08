<?php

namespace App\Controllers;

use App\Models\UserModel;

final class LibUpload extends BaseController
{
    private const MAX_BYTES = 10485760;

    public function index()
    {
        $user = (new UserModel())->getUser(session()->get('userid'));
        if (! $user || ! in_array((int) $user->level, [1, 2], true)) {
            return redirect()->to(site_url('lib'))->with('msgDanger', 'Access Denied!');
        }

        $file = $this->request->getFile('libfile') ?? $this->request->getFile('fileToUpload');
        if (! $file) {
            return $this->fail('No file was uploaded. Check the file size against the server upload limit.');
        }
        if (! $file->isValid()) {
            return $this->fail($file->getErrorString());
        }

        $name = $file->getClientName();
        if (! preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,120}\.so\z/iD', $name) || str_contains($name, '..')) {
            return $this->fail('Only a plain .so filename is allowed.');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            return $this->fail('The library is larger than the 10 MB limit.');
        }

        $directory = FCPATH . 'Farlight';
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            return $this->fail('The library directory could not be created.');
        }

        $temporary = '.upload-' . bin2hex(random_bytes(8)) . '.part';
        try {
            if (! $file->move($directory, $temporary)) {
                return $this->fail('The uploaded file could not be stored.');
            }
        } catch (\Throwable $error) {
            log_message('error', 'Library upload move failed: {message}', ['message' => $error->getMessage()]);

            return $this->fail('The uploaded file could not be stored.');
        }

        $temporaryPath = $directory . DIRECTORY_SEPARATOR . $temporary;
        $handle        = @fopen($temporaryPath, 'rb');
        $magic         = $handle ? fread($handle, 4) : '';
        if ($handle) {
            fclose($handle);
        }
        if ($magic !== "\x7FELF") {
            @unlink($temporaryPath);

            return $this->fail('The uploaded file is not a valid Android .so library.');
        }

        $destination = $directory . DIRECTORY_SEPARATOR . $name;
        $relative    = 'Farlight/' . $name;
        $backup      = $destination . '.bak-' . bin2hex(random_bytes(6));
        $hadPrevious = is_file($destination);

        if ($hadPrevious && ! @rename($destination, $backup)) {
            @unlink($temporaryPath);

            return $this->fail('The previous library is locked and was not replaced.');
        }
        if (! @rename($temporaryPath, $destination)) {
            if ($hadPrevious) {
                @rename($backup, $destination);
            }
            @unlink($temporaryPath);

            return $this->fail('The new library could not be activated. The previous file was preserved.');
        }

        @chmod($destination, 0644);

        try {
            $this->recordUpload($name, $relative, (int) $file->getSize());
        } catch (\Throwable $error) {
            @unlink($destination);
            if ($hadPrevious) {
                @rename($backup, $destination);
            }
            log_message('error', 'Library database update failed: {message}', ['message' => $error->getMessage()]);

            return $this->fail('The database update failed, so the previous library was restored.');
        }

        if ($hadPrevious) {
            @unlink($backup);
        }

        return redirect()->to(site_url('lib'))
            ->with('msgSuccess', 'Library uploaded. URL: ' . base_url($relative));
    }

    private function recordUpload(string $name, string $relative, int $bytes): void
    {
        $db = db_connect();
        if (! $db->tableExists('lib')) {
            throw new \RuntimeException('The lib table is missing.');
        }

        $size = $this->formatSize($bytes);
        $now  = date('Y-m-d H:i:s');
        $data = [];
        $values = [
            'file'      => $name,
            'file_type' => $relative,
            'file_size' => $size,
            'time'      => $now,
            'name'      => $name,
            'size'      => $size,
            'path'      => $relative,
            'link'      => base_url($relative),
            'last_modified' => time(),
        ];
        foreach ($values as $column => $value) {
            if ($db->fieldExists($column, 'lib')) {
                $data[$column] = $value;
            }
        }
        if ($data === []) {
            throw new \RuntimeException('The lib table has no writable status columns.');
        }

        $existing = $db->table('lib')->where('id', 1)->get(1)->getRowArray()
            ?? $db->table('lib')->orderBy('id', 'ASC')->get(1)->getRowArray();

        if ($existing) {
            $db->table('lib')->where('id', $existing['id'])->update($data);
        } else {
            $db->table('lib')->insert($data);
        }
    }

    private function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $index = 0;
        while ($bytes >= 1024 && $index < count($units) - 1) {
            $bytes /= 1024;
            $index++;
        }

        return round($bytes, 2) . ' ' . $units[$index];
    }

    private function fail(string $message)
    {
        return redirect()->to(site_url('lib'))->with('msgDanger', $message);
    }
}
