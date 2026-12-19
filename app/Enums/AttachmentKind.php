<?php

namespace App\Enums;

enum AttachmentKind: string
{
    case Selfie = 'selfie';
    case Nota = 'nota';
    case FotoBarang = 'foto_barang';
    case BuktiTransfer = 'bukti_transfer';
    case SuratDokter = 'surat_dokter';
}
