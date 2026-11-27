<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use TCPDF;

class DocumentController extends Controller
{
    public function generate(Request $request, Project $project, string $type): Response
    {
        if (!$request->user()->canAccessProject($project)) {
            abort(404, 'Proyek tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $type = strtolower($type);
        if (!in_array($type, ['quotation', 'invoice'], true)) {
            abort(400, 'Jenis dokumen tidak dikenal.');
        }

        $isDownload = $request->boolean('download');

        $project->load(['customer', 'parts', 'payments']);
        $parts = $project->parts;
        $payments = $project->payments;
        $summary = settlement_summary($project, $payments);
        $amounts = money_breakdown((float) $project->total_payment_exclude_ppn, (float) $project->ppn_rate);
        $split = money_split($amounts['total']);

        $customer = $project->customer;
        $customerName = $customer?->name ?? ($project->customer_name ?: '-');
        $customerAddress = trim((string) ($project->customer_address ?: ($customer?->address ?? '')));
        $customerPhone = trim((string) ($customer?->phone ?? ''));
        $customerEmail = trim((string) ($customer?->email ?? ''));

        $paymentMethod = 'Transfer Bank';
        foreach ($payments->reverse() as $pay) {
            if (!empty($pay->method)) {
                $paymentMethod = ucfirst((string) $pay->method);
                break;
            }
        }

        $title = $type === 'invoice' ? 'INVOICE' : 'QUOTATION';
        $docNumber = (string) (($type === 'invoice' ? $project->invoice_number : $project->quotation_number) ?: $project->project_number);
        $docDate = (string) ($project->po_date ?? '');

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator(setting('company_name', 'TEKNOPRO'));
        $pdf->SetAuthor(setting('company_name', 'TEKNOPRO'));
        $pdf->SetTitle($title . ' ' . $docNumber);
        $pdf->SetSubject($project->project_name);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(true, 14);
        $pdf->SetMargins(14, 12, 14);
        $pdf->SetFont('helvetica', '', 8.5);
        $pdf->AddPage();

        $h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $num = static fn ($v) => number_format((float) $v, 2, '.', ',');
        $rp = static fn ($v) => 'Rp ' . number_format((float) $v, 2, '.', ',');
        $tglSlash = static fn ($v) => ($v && $v !== '0000-00-00') ? date('d/m/Y', strtotime((string) $v)) : '-';

        $companyName = setting('company_name', 'PT. TEKNOPRO SUKSES PERSADA');
        $companyAddress = setting('company_address', 'Jl. Masjid Al-Mujahidin, Blok C3, RT/RW 003/001, Setiadarma, Tambun Selatan, Bekasi Regency, West Java 17510');
        $companyPhone = setting('company_phone', '');
        $companyEmail = setting('company_email', '');
        $companyNpwp = setting('company_npwp', '');

        $rateLabel = rtrim(rtrim(number_format($amounts['rate'], 2, '.', ','), '0'), '.');
        $logo = public_path('assets/images/logo_teknopro.png');
        $logoHtml = is_file($logo) ? '<img src="' . $h($logo) . '" height="34">' : '';

        $styles = '
        <style>
            table { border-collapse: collapse; }
            .inv-title { font-size: 16pt; font-weight: bold; text-decoration: underline; color: #111111; text-align: center; }
            .inv-num { font-size: 9.5pt; color: #222222; text-align: center; }
            .mitra-box { border: 1px solid #333333; padding: 7px 9px; font-size: 8.5pt; line-height: 1.45; color: #111111; }
            .meta-tbl td { font-size: 8.5pt; color: #111111; padding: 2px 3px; }
            .items-th { border: 1px solid #333333; padding: 5px 4px; font-size: 8pt; font-weight: bold; text-align: center; color: #111111; background-color: #FFFFFF; }
            .items-td { border-left: 1px solid #333333; border-right: 1px solid #333333; padding: 5px 5px; font-size: 8pt; color: #111111; }
            .items-bottom { border-bottom: 1px solid #333333; }
            .sum-box { border: 1px solid #333333; }
            .sum-row td { font-size: 8.2pt; padding: 2.5px 6px; color: #111111; }
            .sum-line { border-top: 1px solid #333333; }
            .footer-txt { font-size: 8pt; color: #222222; line-height: 1.45; }
        </style>';

        $headerHtml = $styles . '
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="30%" valign="top">' . $logoHtml . '</td>
                <td width="40%" valign="bottom" align="center">
                    <div class="inv-title">' . $h($title) . '</div>
                    <div class="inv-num">' . $h($docNumber) . '</div>
                </td>
                <td width="30%" valign="top"></td>
            </tr>
        </table>';
        $pdf->writeHTML($headerHtml, true, false, false, false, '');
        $pdf->Ln(3);

        $dueDateStr = $project->due_date_settlement ?: $project->delivery_date;
        $mitraLines = '<strong>' . $h($customerName) . '</strong><br>';
        if ($customerAddress !== '') {
            $mitraLines .= nl2br($h($customerAddress)) . '<br>';
        }
        if ($customerPhone !== '') {
            $mitraLines .= 'Phone : ' . $h($customerPhone) . '<br>';
        }
        if ($customerEmail !== '') {
            $mitraLines .= 'Email : ' . $h($customerEmail);
        }

        $metaRows = '
        <table class="meta-tbl" width="100%" cellpadding="0" cellspacing="0">
            <tr><td width="42%">Tanggal</td><td width="5%">:</td><td width="53%">' . $h($tglSlash($docDate ?: date('Y-m-d'))) . '</td></tr>
            <tr><td>PO/WO No.</td><td>:</td><td>' . $h($project->po_number ?: '-') . '</td></tr>
            <tr><td>Tanggal PO/WO</td><td>:</td><td>' . $h($tglSlash($project->po_date)) . '</td></tr>
            <tr><td>Metode Pembayaran</td><td>:</td><td>' . $h($paymentMethod) . '</td></tr>
            <tr><td>Tgl. Jatuh Tempo</td><td>:</td><td>' . $h($tglSlash($dueDateStr)) . '</td></tr>
        </table>';

        $infoHtml = $styles . '
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="45%" valign="top">
                    <div style="font-size:8.5pt;margin-bottom:3px;color:#111111;">Kepada Yth,</div>
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr><td class="mitra-box">' . $mitraLines . '</td></tr>
                    </table>
                </td>
                <td width="11%"></td>
                <td width="44%" valign="middle" style="padding-top:12px;">' . $metaRows . '</td>
            </tr>
        </table>';
        $pdf->writeHTML($infoHtml, true, false, false, false, '');
        $pdf->Ln(4);

        $rowsHtml = '';
        $no = 1;
        $minRows = 8;
        $countParts = $parts->count();

        foreach ($parts as $idx => $part) {
            $isLast = ($idx === $countParts - 1) && ($countParts >= $minRows);
            $bCls = $isLast ? ' items-bottom' : '';
            $pajakLabel = ((float) $amounts['rate'] > 0) ? ('PPN ' . $rateLabel . '%') : '-';
            $rowsHtml .= '<tr>'
                . '<td class="items-td' . $bCls . '" width="5%" align="center">' . $no++ . '</td>'
                . '<td class="items-td' . $bCls . '" width="29%"><strong>' . $h($part->part_name) . '</strong><br><span style="color:#444444;">' . $h($project->project_name) . '</span></td>'
                . '<td class="items-td' . $bCls . '" width="10%" align="center">' . (int) $part->quantity . '</td>'
                . '<td class="items-td' . $bCls . '" width="8%" align="center">' . $h($part->unit ?? 'PCS') . '</td>'
                . '<td class="items-td' . $bCls . '" width="8%" align="center">0 %</td>'
                . '<td class="items-td' . $bCls . '" width="10%" align="center">' . $h($pajakLabel) . '</td>'
                . '<td class="items-td' . $bCls . '" width="15%" align="right">' . $num($part->unit_price) . '</td>'
                . '<td class="items-td' . $bCls . '" width="15%" align="right">' . $num($part->amount) . '</td>'
                . '</tr>';
        }

        for ($i = $countParts; $i < $minRows; $i++) {
            $isLast = ($i === $minRows - 1);
            $bCls = $isLast ? ' items-bottom' : '';
            $rowsHtml .= '<tr>'
                . '<td class="items-td' . $bCls . '" width="5%">&nbsp;</td>'
                . '<td class="items-td' . $bCls . '" width="29%">&nbsp;</td>'
                . '<td class="items-td' . $bCls . '" width="10%">&nbsp;</td>'
                . '<td class="items-td' . $bCls . '" width="8%">&nbsp;</td>'
                . '<td class="items-td' . $bCls . '" width="8%">&nbsp;</td>'
                . '<td class="items-td' . $bCls . '" width="10%">&nbsp;</td>'
                . '<td class="items-td' . $bCls . '" width="15%">&nbsp;</td>'
                . '<td class="items-td' . $bCls . '" width="15%">&nbsp;</td>'
                . '</tr>';
        }

        $itemsHtml = $styles . '
        <table width="100%" cellpadding="0" cellspacing="0">
            <thead>
                <tr>
                    <th class="items-th" width="5%" rowspan="2" valign="middle">No.</th>
                    <th class="items-th" width="29%" rowspan="2" valign="middle">Deskripsi</th>
                    <th class="items-th" width="10%" rowspan="2" valign="middle">Kuantitas</th>
                    <th class="items-th" width="8%" rowspan="2" valign="middle">Unit</th>
                    <th class="items-th" width="8%" rowspan="2" valign="middle">Diskon</th>
                    <th class="items-th" width="10%" rowspan="2" valign="middle">Pajak</th>
                    <th class="items-th" width="30%" colspan="2">Harga (Rp)</th>
                </tr>
                <tr>
                    <th class="items-th" width="15%">/ Unit</th>
                    <th class="items-th" width="15%">Jumlah</th>
                </tr>
            </thead>
            <tbody>' . $rowsHtml . '</tbody>
        </table>';
        $pdf->writeHTML($itemsHtml, true, false, false, false, '');
        $pdf->Ln(3);

        $terbilangAmount = ($type === 'invoice' && $summary['outstanding'] > 0)
            ? $summary['outstanding']
            : $amounts['total'];
        $terbilangText = terbilang_rupiah($terbilangAmount);
        $dpDate = $project->dp_90_payment_date ?: $project->po_date;
        $settleDue = $project->due_date_settlement ?: $project->delivery_date;
        $jumlahTertagih = ($type === 'invoice') ? $summary['outstanding'] : $amounts['total'];

        $summaryBoxHtml = $styles . '
        <table class="sum-box" width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="48%" valign="top" style="border-right:1px solid #333333;padding:6px 8px;">
                    <div style="font-size:8.5pt;color:#111111;">Terbilang :</div>
                    <div style="font-size:8.5pt;color:#111111;margin-top:8px;padding-left:6px;line-height:1.4;">
                        ' . $h($terbilangText) . '
                    </div>
                </td>
                <td width="52%" valign="top" style="padding:0;">
                    <table class="sum-row" width="100%" cellpadding="0" cellspacing="0">
                        <tr><td width="56%"><strong>Subtotal</strong></td><td width="44%" align="right">' . $rp($amounts['dpp']) . '</td></tr>
                        <tr><td><strong>Total Diskon</strong></td><td align="right">Rp (0.00)</td></tr>
                        <tr><td><strong>Pajak (PPN ' . $h($rateLabel) . '%)</strong></td><td align="right">' . $rp($amounts['ppn']) . '</td></tr>
                        <tr><td><strong>Total</strong></td><td align="right">' . $rp($amounts['total']) . '</td></tr>
                        <tr><td><strong>Sudah Dibayar</strong></td><td align="right">' . $rp($summary['paid']) . '</td></tr>
                        <tr><td colspan="2" class="sum-line" style="padding:3px 6px;"><strong>Down Payment &amp; Pelunasan</strong></td></tr>
                        <tr><td style="padding:1px 6px;">DP 90% (' . $h($tglSlash($dpDate)) . ')</td><td align="right" style="padding:1px 6px;">' . $rp($split['dp']) . '</td></tr>
                        <tr><td style="padding:1px 6px 4px 6px;">Pelunasan 10% (' . $h($tglSlash($settleDue)) . ')</td><td align="right" style="padding:1px 6px 4px 6px;">' . $rp($split['settlement']) . '</td></tr>
                        <tr><td class="sum-line" style="padding:5px 6px;"><strong>Jumlah Tertagih</strong></td><td class="sum-line" align="right" style="padding:5px 6px;"><strong>' . $rp($jumlahTertagih) . '</strong></td></tr>
                    </table>
                </td>
            </tr>
        </table>';
        $pdf->writeHTML($summaryBoxHtml, true, false, false, false, '');
        $pdf->Ln(4);

        $bankBits = array_filter([setting('bank_name', ''), setting('bank_branch', '')]);
        $bankLine = trim(implode(' · ', $bankBits));
        $bankAcct = setting('bank_account_number', '-');
        $bankHolder = setting('bank_account_name', '-');
        $signerName = setting('signer_name', '');
        $signerRole = trim((string) setting('document_signer_role', ''));
        $documentTerms = trim((string) setting('document_terms', ''));

        $companyFooterLines = '';
        if ($companyNpwp !== '') {
            $companyFooterLines .= 'No. NPWP : ' . $h($companyNpwp) . '<br>';
        }
        $companyFooterLines .= '<strong>' . $h($companyName) . '</strong><br>';
        if ($companyAddress !== '') {
            $companyFooterLines .= nl2br($h($companyAddress)) . '<br>';
        }
        if ($companyPhone !== '') {
            $companyFooterLines .= 'Telp : ' . $h($companyPhone) . '<br>';
        }
        if ($companyEmail !== '') {
            $companyFooterLines .= 'Email : ' . $h($companyEmail);
        }

        $termsHtml = '';
        if ($documentTerms !== '') {
            $termsHtml = '<div class="footer-txt" style="margin-bottom:10px;"><strong>Syarat &amp; Ketentuan:</strong><br>'
                . nl2br($h($documentTerms)) . '</div>';
        }

        $signerRoleHtml = $signerRole !== ''
            ? '<div style="font-size:8pt;color:#444444;margin-top:2px;">' . $h($signerRole) . '</div>'
            : '';

        $bottomHtml = $styles . $termsHtml . '
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="54%" valign="top">
                    <div class="footer-txt">Pembayaran mohon ditransfer via rekening :<br>
                        <div style="padding-left:10px;margin-top:3px;">
                        <strong>' . $h($bankLine ?: '-') . '</strong><br>
                        No. Rek : ' . $h($bankAcct) . '<br>
                        A/n : ' . $h($bankHolder) . '
                        </div>
                    </div>
                    <br><br>
                    <div class="footer-txt">' . $companyFooterLines . '</div>
                </td>
                <td width="46%" valign="top" align="center">
                    <div style="font-size:9pt;font-weight:bold;color:#111111;">Dengan Hormat</div>
                    <br><br><br><br>
                    <div style="font-size:9pt;font-weight:bold;color:#111111;">' . $h($signerName ?: '________________') . '</div>
                    ' . $signerRoleHtml . '
                </td>
            </tr>
        </table>';
        $pdf->writeHTML($bottomHtml, true, false, false, false, '');

        $filename = ($type === 'invoice' ? 'kwitansi-invoice-' : 'quotation-')
            . preg_replace('/[^A-Za-z0-9._-]/', '-', $docNumber ?: (string) $project->id) . '.pdf';

        if (!$request->boolean('preview')) {
            log_activity('documents_sent', 'project', $project->id, ['type' => $type, 'number' => $docNumber]);
        }

        $pdfBytes = $pdf->Output($filename, 'S');
        $disposition = $isDownload ? 'attachment' : 'inline';

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
        ]);
    }
}
