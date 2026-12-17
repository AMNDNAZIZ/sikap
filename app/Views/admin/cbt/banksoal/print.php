<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cetak Bank Soal - <?= esc($bank['code'] ?? '-') ?></title>
  <?= $this->include('partials/favicon') ?>

  <!-- MathJax v3 untuk render rumus matematika LaTeX & MathML -->
  <script>
    window.MathJax = {
      tex: {
        inlineMath: [['$', '$'], ['\\(', '\\)']],
        displayMath: [['$$', '$$'], ['\\[', '\\]']],
        processEscapes: true,
        processEnvironments: true
      },
      options: {
        skipHtmlTags: ['script', 'noscript', 'style', 'textarea', 'pre']
      },
      startup: {
        typeset: true,
        pageReady: () => {
          return MathJax.startup.defaultPageReady().then(() => {
            const badge = document.getElementById('mathStatusBadge');
            if (badge) {
              badge.style.background = '#dcfce7';
              badge.style.color = '#166534';
              badge.style.borderColor = '#86efac';
              badge.textContent = '✓ Rumus Matematika Siap';
            }
          });
        }
      }
    };
  </script>
  <script async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>

  <style>
    @page {
      size: A4 portrait;
      margin: 14mm 15mm;
    }

    * {
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
      font-size: 10.5pt;
      line-height: 1.5;
      color: #111827;
      margin: 0;
      padding: 0;
      background-color: #e2e8f0;
    }

    /* ── Toolbar Kontrol (Hanya Layar) ── */
    .print-toolbar {
      position: sticky;
      top: 0;
      z-index: 100;
      background: #ffffff;
      border-bottom: 1px solid #cbd5e1;
      padding: 10px 18px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }

    .toolbar-left,
    .toolbar-right {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
    }

    .btn-tool {
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      padding: 6px 14px;
      font-size: 9.5pt;
      font-weight: 600;
      cursor: pointer;
      background: #fff;
      color: #1e293b;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .btn-tool-primary {
      background: #1d4ed8;
      border-color: #1d4ed8;
      color: #ffffff;
    }

    .btn-tool-primary:hover {
      background: #1e40af;
    }

    .btn-tool:hover:not(.btn-tool-primary) {
      background: #f8fafc;
    }

    .toggle-label {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 9.5pt;
      color: #334155;
      cursor: pointer;
      user-select: none;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 6px;
      padding: 5px 10px;
    }

    .math-badge {
      font-size: 8.5pt;
      font-weight: 600;
      padding: 4px 10px;
      border-radius: 999px;
      background: #fef9c3;
      color: #854d0e;
      border: 1px solid #fde047;
    }

    /* ── Kertas Cetak A4 ── */
    .paper-sheet {
      width: 210mm;
      min-height: 297mm;
      margin: 18px auto 28px;
      background: #ffffff;
      padding: 14mm 15mm;
      box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
    }

    /* ── Kop & Header Bank Soal ── */
    .kop-box {
      display: table;
      width: 100%;
      border-bottom: 2.5px solid #0f172a;
      padding-bottom: 8px;
      margin-bottom: 12px;
    }

    .kop-logo {
      display: table-cell;
      width: 68px;
      vertical-align: middle;
      text-align: left;
    }

    .kop-logo img {
      max-width: 58px;
      max-height: 58px;
      object-fit: contain;
    }

    .kop-text {
      display: table-cell;
      vertical-align: middle;
      text-align: center;
    }

    .kop-text .school-name {
      font-size: 13pt;
      font-weight: 700;
      text-transform: uppercase;
      color: #0f172a;
      margin: 0;
    }

    .kop-text .school-meta {
      font-size: 8.5pt;
      color: #475569;
      margin: 2px 0 0;
    }

    .doc-heading {
      text-align: center;
      margin-bottom: 12px;
    }

    .doc-heading h2 {
      margin: 0;
      font-size: 12.5pt;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      color: #0f172a;
    }

    .info-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 14px;
      font-size: 9.5pt;
      border-top: 1px solid #cbd5e1;
      border-bottom: 1px solid #cbd5e1;
    }

    .info-table td {
      padding: 4px 6px;
      vertical-align: top;
    }

    /* ── Header Bagian Tipe Soal ── */
    .section-header {
      margin-top: 16px;
      margin-bottom: 10px;
      padding: 7px 11px;
      background-color: #f1f5f9;
      border-left: 4px solid #1e40af;
      border-top: 1px solid #cbd5e1;
      border-right: 1px solid #cbd5e1;
      border-bottom: 1px solid #cbd5e1;
      break-after: avoid;
      page-break-after: avoid;
    }

    .section-title {
      font-size: 10.5pt;
      font-weight: 700;
      color: #0f172a;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
    }

    .section-instruction {
      font-size: 9.2pt;
      color: #334155;
      line-height: 1.4;
      font-style: italic;
    }

    /* ── Item Soal ── */
    .question-item {
      margin-bottom: 14px;
    }

    .question-row {
      display: table;
      width: 100%;
    }

    .q-num {
      display: table-cell;
      width: 26px;
      font-weight: 700;
      vertical-align: top;
      padding-right: 4px;
    }

    .q-body {
      display: table-cell;
      vertical-align: top;
      word-wrap: break-word;
      overflow-wrap: break-word;
    }

    .q-body p:first-child {
      margin-top: 0;
    }

    .q-body p:last-child {
      margin-bottom: 0;
    }

    .q-body p {
      margin: 0 0 6px 0;
    }

    .q-body img,
    .opt-body img {
      max-width: 100%;
      max-height: 260px;
      height: auto;
      display: block;
      margin: 6px 0;
    }

    .q-body table,
    .opt-body table {
      width: 100%;
      border-collapse: collapse;
      margin: 6px 0;
      font-size: 9.5pt;
    }

    .q-body table th,
    .q-body table td,
    .opt-body table th,
    .opt-body table td {
      border: 1px solid #64748b;
      padding: 4px 6px;
    }

    /* ── Opsi PG & PG Kompleks ── */
    .options-list {
      margin-top: 6px;
      padding-left: 26px;
    }

    .opt-row {
      display: table;
      width: 100%;
      margin-bottom: 4px;
      padding: 2px 4px;
      border-radius: 4px;
      break-inside: avoid;
      page-break-inside: avoid;
    }

    .opt-label {
      display: table-cell;
      width: 22px;
      font-weight: 700;
      vertical-align: top;
    }

    .opt-body {
      display: table-cell;
      vertical-align: top;
    }

    .opt-body p {
      margin: 0;
    }

    .opt-key-tag {
      display: none;
      margin-left: 8px;
      font-size: 8.5pt;
      font-weight: 700;
      color: #15803d;
    }

    body.show-keys .opt-row.is-correct {
      background-color: #f0fdf4;
      border-left: 3px solid #16a34a;
    }

    body.show-keys .opt-row.is-correct .opt-key-tag {
      display: inline;
    }

    /* ── Tabel Benar / Salah & Menjodohkan ── */
    .sub-table-wrap {
      padding-left: 26px;
      margin-top: 6px;
    }

    .bs-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 9.8pt;
    }

    .bs-table th,
    .bs-table td {
      border: 1px solid #94a3b8;
      padding: 5px 8px;
      text-align: left;
      vertical-align: top;
    }

    .bs-table tr {
      break-inside: avoid;
      page-break-inside: avoid;
    }

    .bs-table th {
      background-color: #f8fafc;
      font-weight: 700;
    }

    .bs-table td p {
      margin: 0;
    }

    .bs-key-mark {
      display: none;
      font-weight: 700;
      color: #15803d;
    }

    body.show-keys .bs-key-mark {
      display: inline;
    }

    /* ── Kotak Jawaban Esai ── */
    .esai-box-wrap {
      padding-left: 26px;
      margin-top: 8px;
    }

    .esai-box {
      width: 100%;
      min-height: 70px;
      border: 1px dashed #94a3b8;
      border-radius: 4px;
      break-inside: avoid;
      page-break-inside: avoid;
    }

    .answer-key-panel {
      display: none;
      margin-top: 6px;
      margin-left: 26px;
      padding: 6px 10px;
      background: #f0fdf4;
      border: 1px solid #86efac;
      border-radius: 4px;
      font-size: 9.2pt;
      color: #166534;
      break-inside: avoid;
      page-break-inside: avoid;
    }

    body.show-keys .answer-key-panel {
      display: block;
    }

    body.hide-kop .kop-box {
      display: none;
    }

    /* ── MathJax CHTML rapi pada garis teks ── */
    mjx-container {
      font-size: 102% !important;
      vertical-align: middle;
    }

    mjx-container[display="true"] {
      margin: 6px 0 !important;
      text-align: left !important;
    }

    .print-footer {
      margin-top: 22px;
      padding-top: 8px;
      border-top: 1px solid #cbd5e1;
      font-size: 8.5pt;
      color: #64748b;
      display: flex;
      justify-content: space-between;
    }

    @media print {
      body {
        background: #ffffff !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }

      .no-print {
        display: none !important;
      }

      .paper-sheet {
        width: 100% !important;
        min-height: auto !important;
        margin: 0 !important;
        padding: 0 !important;
        box-shadow: none !important;
      }
    }
  </style>
</head>
<body>
  <!-- Toolbar Cetak -->
  <div class="print-toolbar no-print">
    <div class="toolbar-left">
      <button type="button" class="btn-tool btn-tool-primary" onclick="handlePrintClick()">
        🖨️ Cetak / Simpan PDF
      </button>
      <button type="button" class="btn-tool" onclick="handleCloseClick()">
        ⬅️ Tutup / Kembali
      </button>
      <span id="mathStatusBadge" class="math-badge">⏳ Memuat rumus matematika...</span>
    </div>
    <div class="toolbar-right">
      <label class="toggle-label">
        <input type="checkbox" id="chkShowKop" checked onchange="document.body.classList.toggle('hide-kop', !this.checked)">
        Tampilkan Kop Sekolah
      </label>
      <label class="toggle-label">
        <input type="checkbox" id="chkShowKeys" onchange="document.body.classList.toggle('show-keys', this.checked)">
        Tampilkan Kunci Jawaban
      </label>
    </div>
  </div>

  <?php
  $school = (array) ($school ?? []);
  $logoSrc = '';
  if (!empty($school['logo']) && is_file(FCPATH . ltrim($school['logo'], '/'))) {
      $logoSrc = base_url(ltrim($school['logo'], '/'));
  }

  if (!function_exists('cbt_to_roman')) {
      function cbt_to_roman(int $number): string
      {
          $map = [
              'M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400,
              'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40,
              'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1
          ];
          $res = '';
          while ($number > 0) {
              foreach ($map as $roman => $int) {
                  if ($number >= $int) {
                      $number -= $int;
                      $res .= $roman;
                      break;
                  }
              }
          }
          return $res ?: 'I';
      }
  }

  $typeTitles = [
      'pg'          => 'PILIHAN GANDA',
      'pg_kompleks' => 'PILIHAN GANDA KOMPLEKS',
      'benar_salah' => 'BENAR / SALAH',
      'jodohkan'    => 'MENJODOHKAN',
      'esai'        => 'URAIAN / ESAI',
  ];

  $extractPetunjuk = static function (string &$text): ?string {
      $petunjuk = null;
      if (preg_match('/<(p|div|blockquote)[^>]*>(?:\s*<(?:strong|b|span)[^>]*>)?\s*(Petunjuk\s+(?:pengerjaan|soal|khusus).*?)<\/\1>/is', $text, $m)) {
          $petunjuk = trim(strip_tags($m[2]));
          $text = str_replace($m[0], '', $text);
      } elseif (preg_match('/<(strong|b)[^>]*>\s*(Petunjuk\s+(?:pengerjaan|soal|khusus).*?)<\/\1>/is', $text, $m)) {
          $petunjuk = trim(strip_tags($m[2]));
          $text = str_replace($m[0], '', $text);
      } elseif (preg_match('/(Petunjuk\s+(?:pengerjaan|soal|khusus)[^<\r\n]+(?:\.[^<\r\n]+)*)/is', $text, $m)) {
          $petunjuk = trim(strip_tags($m[1]));
          $text = str_replace($m[0], '', $text);
      }
      $text = preg_replace('/(<p[^>]*>\s*(?:&nbsp;|\s)*<\/p>)+$/i', '', trim($text));
      return $petunjuk;
  };

  $formatInstruction = static function (?string $rawPetunjuk, string $type): string {
      if (!empty($rawPetunjuk)) {
          $clean = preg_replace('/^Petunjuk\s+(?:pengerjaan\s+)?(?:untuk\s+penyusun\s+soal\s+adalah\s*|soal\s*[:\-–]?\s*|:\s*)/i', '', $rawPetunjuk);
          $clean = ucfirst(trim((string) $clean));
          if ($clean !== '') {
              return '<strong>Petunjuk:</strong> ' . esc($clean);
          }
      }
      return match ($type) {
          'pg'          => '<strong>Petunjuk:</strong> Pilihlah salah satu jawaban yang paling tepat.',
          'pg_kompleks' => '<strong>Petunjuk:</strong> Pilihlah semua jawaban yang benar pada butir soal berikut (jawaban benar lebih dari satu).',
          'benar_salah' => '<strong>Petunjuk:</strong> Tentukan apakah setiap pernyataan berikut bernilai <strong>Benar (B)</strong> atau <strong>Salah (S)</strong>.',
          'jodohkan'    => '<strong>Petunjuk:</strong> Pasangkanlah pernyataan pada kolom kiri dengan jawaban yang sesuai pada kolom kanan.',
          'esai'        => '<strong>Petunjuk:</strong> Jawablah pertanyaan-pertanyaan berikut dengan jelas dan benar.',
          default       => '',
      };
  };

  $processedQuestions = [];
  $currentSectionType = null;
  $sectionIndex       = 0;

  foreach ($questions as $q) {
      $text      = (string) ($q['question_text_clean'] ?? '');
      $extracted = $extractPetunjuk($text);
      $q['question_text_clean'] = $text;

      $qType = (string) ($q['question_type'] ?? 'pg');
      $isSectionChange = ($currentSectionType === null || $currentSectionType !== $qType);
      if ($isSectionChange) {
          $currentSectionType = $qType;
          $sectionIndex++;
      }

      $q['_section_change'] = $isSectionChange;
      $q['_section_index']  = $sectionIndex;
      $q['_section_type']   = $qType;
      $q['_instruction']    = $formatInstruction($extracted, $qType);

      $processedQuestions[] = $q;
  }
  ?>

  <div class="paper-sheet">
    <!-- Kop Sekolah -->
    <div class="kop-box">
      <?php if ($logoSrc !== ''): ?>
        <div class="kop-logo">
          <img src="<?= esc($logoSrc) ?>" alt="Logo Sekolah">
        </div>
      <?php endif; ?>
      <div class="kop-text">
        <div class="school-name"><?= esc($school['name'] ?? 'BANK SOAL CBT ESPATA') ?></div>
        <?php if (!empty($school['address']) || !empty($school['city_regency'])): ?>
          <div class="school-meta">
            <?= esc(trim(($school['address'] ?? '') . ' ' . ($school['city_regency'] ?? ''))) ?>
            <?= !empty($school['phone']) ? ' | Telp: ' . esc($school['phone']) : '' ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="doc-heading">
      <h2>Naskah Bank Soal Ujian</h2>
    </div>

    <table class="info-table">
      <tr>
        <td style="width: 17%;">Kode Bank</td>
        <td style="width: 2%;">:</td>
        <td style="width: 31%;"><strong><?= esc($bank['code'] ?? '-') ?></strong></td>
        <td style="width: 17%;">Mata Pelajaran</td>
        <td style="width: 2%;">:</td>
        <td style="width: 31%;"><?= esc($bank['subject_name'] ?? '-') ?></td>
      </tr>
      <tr>
        <td>Tingkat / Kelas</td>
        <td>:</td>
        <td><?= esc($bank['level'] ?? '-') ?></td>
        <td>Jumlah Soal</td>
        <td>:</td>
        <td><?= count($processedQuestions) ?> Butir</td>
      </tr>
      <?php if (!empty($bank['teacher_name'])): ?>
      <tr>
        <td>Guru Penyusun</td>
        <td>:</td>
        <td colspan="4"><?= esc($bank['teacher_name']) ?></td>
      </tr>
      <?php endif; ?>
    </table>

    <div class="content">
      <?php if (empty($processedQuestions)): ?>
        <p style="text-align: center; color: #64748b; padding: 24px 0;">Belum ada butir soal pada bank soal ini.</p>
      <?php else: ?>
        <?php foreach ($processedQuestions as $i => $q): ?>
          <?php if ($q['_section_change']): ?>
            <div class="section-header">
              <div class="section-title">
                BAGIAN <?= cbt_to_roman((int) $q['_section_index']) ?>: <?= esc($typeTitles[$q['_section_type']] ?? strtoupper($q['_section_type'])) ?>
              </div>
              <?php if (!empty($q['_instruction'])): ?>
                <div class="section-instruction"><?= $q['_instruction'] ?></div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <?php
          $qType = $q['question_type'] ?? 'pg';
          $correctRaw = strtoupper(trim((string) ($q['correct_option'] ?? '')));
          $correctList = array_values(array_filter(array_map('trim', explode(',', $correctRaw))));
          ?>

          <div class="question-item">
            <div class="question-row">
              <div class="q-num"><?= $i + 1 ?>.</div>
              <div class="q-body">
                <?= $q['question_text_clean'] !== '' ? $q['question_text_clean'] : '<em style="color:#64748b;">(Teks soal kosong)</em>' ?>
              </div>
            </div>

            <?php if ($qType === 'pg' || $qType === 'pg_kompleks'): ?>
              <div class="options-list">
                <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opt): ?>
                  <?php $optVal = $q['option_' . strtolower($opt)] ?? ''; ?>
                  <?php if (trim(strip_tags((string) $optVal, '<img><math>')) !== ''): ?>
                    <?php $isCorrect = in_array($opt, $correctList, true); ?>
                    <div class="opt-row <?= $isCorrect ? 'is-correct' : '' ?>">
                      <div class="opt-label"><?= $opt ?>.</div>
                      <div class="opt-body">
                        <?= $optVal ?>
                        <?php if ($isCorrect): ?>
                          <span class="opt-key-tag">(Kunci Jawaban)</span>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>

            <?php elseif ($qType === 'benar_salah'): ?>
              <div class="sub-table-wrap">
                <table class="bs-table">
                  <thead>
                    <tr>
                      <th style="width: 36px; text-align: center;">No</th>
                      <th>Pernyataan</th>
                      <th style="width: 68px; text-align: center;">Benar</th>
                      <th style="width: 68px; text-align: center;">Salah</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $idx = 0;
                    foreach (['A', 'B', 'C', 'D', 'E'] as $optKey):
                        $optVal = $q['option_' . strtolower($optKey)] ?? '';
                        if (trim(strip_tags((string) $optVal, '<img><math>')) === '') {
                            continue;
                        }
                        $ansKey = strtoupper(trim((string) ($correctList[$idx] ?? '')));
                        $idx++;
                    ?>
                      <tr>
                        <td style="text-align: center; font-weight: 700;"><?= $idx ?></td>
                        <td><?= $optVal ?></td>
                        <td style="text-align: center;">
                          <?php if ($ansKey === 'B'): ?>
                            <span class="bs-key-mark">✓</span>
                          <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                          <?php if ($ansKey === 'S'): ?>
                            <span class="bs-key-mark">✓</span>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

            <?php elseif ($qType === 'jodohkan'): ?>
              <div class="sub-table-wrap">
                <table class="bs-table">
                  <thead>
                    <tr>
                      <th style="width: 36px; text-align: center;">No</th>
                      <th>Pernyataan</th>
                      <th style="width: 42%;">Pasangan / Jawaban</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $idx = 0;
                    foreach (['A', 'B', 'C', 'D', 'E'] as $optKey):
                        $optVal = $q['option_' . strtolower($optKey)] ?? '';
                        if (trim(strip_tags((string) $optVal, '<img><math>')) === '') {
                            continue;
                        }
                        $idx++;
                        $leftPart  = $optVal;
                        $rightPart = '';
                        if (preg_match('/^([\s\S]+?)(?:=>|::|\|)(.+)$/u', $optVal, $pm)) {
                            $leftPart  = trim($pm[1]);
                            $rightPart = trim($pm[2]);
                        }
                    ?>
                      <tr>
                        <td style="text-align: center; font-weight: 700;"><?= $idx ?></td>
                        <td><?= $leftPart ?></td>
                        <td>
                          <?php if ($rightPart !== ''): ?>
                            <span class="bs-key-mark"><?= $rightPart ?></span>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

            <?php elseif ($qType === 'esai'): ?>
              <div class="esai-box-wrap">
                <div class="esai-box"></div>
              </div>
              <?php if (!empty($q['essay_answer']) || $correctRaw !== ''): ?>
                <div class="answer-key-panel">
                  <strong>Kunci / Pedoman Jawaban:</strong><br>
                  <?= !empty($q['essay_answer']) ? $q['essay_answer'] : esc($correctRaw) ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="print-footer">
      <span>Bank Soal: <?= esc($bank['code'] ?? '-') ?> — <?= esc($bank['subject_name'] ?? '-') ?></span>
      <span>Dicetak pada <?= date('d/m/Y H:i') ?></span>
    </div>
  </div>

  <script>
    function handlePrintClick() {
      if (window.MathJax && window.MathJax.startup && window.MathJax.startup.promise) {
        window.MathJax.startup.promise.then(() => {
          window.print();
        });
      } else {
        window.print();
      }
    }

    function handleCloseClick() {
      if (window.opener && !window.opener.closed) {
        window.close();
      } else {
        window.location.href = '<?= site_url('admin/cbt/banksoal') ?>';
      }
    }
  </script>
</body>
</html>
