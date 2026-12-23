<?php

// Aturan proyek: preferensi UI tidak disimpan di localStorage.
// Tema dibaca server dari cookie, bukan dari skrip inline di <head>.

it('memakai kelas gelap di html ketika cookie tema gelap', function () {
    $response = $this->withUnencryptedCookie('theme', 'dark')->get('/login');

    $response->assertOk();
    expect($response->getContent())->toContain('<html lang="id" class="dark">');
});

it('tidak memakai kelas gelap tanpa cookie tema', function () {
    $response = $this->get('/login');

    $response->assertOk();
    expect($response->getContent())->toContain('<html lang="id">');
});

it('tidak menyisakan localStorage di sumber front-end', function () {
    $files = collect(File::allFiles(resource_path()))
        ->filter(fn ($file) => in_array($file->getExtension(), ['js', 'blade.php', 'php'], true));

    $pelanggaran = $files->filter(
        fn ($file) => str_contains($file->getContents(), 'localStorage'),
    )->map(fn ($file) => $file->getRelativePathname());

    expect($pelanggaran->all())->toBe([]);
});
