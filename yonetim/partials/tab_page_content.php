<?php
$htmlFile = dirname(__DIR__) . '/' . $page . '.html';
$existingSections = $pdo->query("SELECT * FROM page_sections WHERE page = " . $pdo->quote($page) . " ORDER BY id")->fetchAll();
$existingKeys = array_column($existingSections, 'section_key');

if (file_exists($htmlFile) && count($existingSections) < 2) {
    $rawHtml = file_get_contents($htmlFile);
    if (preg_match('/<div[^>]*class="[^"]*prose[^"]*"[^>]*>(.*?)<\/div>\s*<\/div>\s*<\/section>/s', $rawHtml, $m)) {
        $proseHtml = $m[1];
        $parts = preg_split('/(<h2[^>]*>.*?<\/h2>)/s', $proseHtml, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        $imported = [];
        $preContent = '';
        $i = 0;

        while ($i < count($parts)) {
            $part = trim($parts[$i]);
            if (preg_match('/<h2[^>]*>(.*?)<\/h2>/s', $part, $hm)) {
                $titleHtml = $hm[1];
                $titleTr = '';
                $titleEn = '';
                if (preg_match('/data-lang="tr"[^>]*>(.*?)<\/span>/s', $titleHtml, $tm)) $titleTr = strip_tags($tm[1]);
                if (preg_match('/data-lang="en"[^>]*>(.*?)<\/span>/s', $titleHtml, $em)) $titleEn = strip_tags($em[1]);
                if (!$titleTr && !$titleEn) $titleTr = strip_tags($titleHtml);

                $raw = mb_strtolower($titleEn ?: $titleTr, 'UTF-8');
                $trMap = ['ç'=>'c','ğ'=>'g','ı'=>'i','ö'=>'o','ş'=>'s','ü'=>'u','â'=>'a','î'=>'i','û'=>'u'];
                $raw = strtr($raw, $trMap);
                $sectionKey = trim(preg_replace('/[^a-z0-9]+/', '_', $raw), '_');

                $contentTr = '';
                $contentEn = '';
                if (isset($parts[$i + 1]) && !preg_match('/^<h2/i', trim($parts[$i + 1]))) {
                    $body = $parts[$i + 1];
                    preg_match_all('/<(?:p|div|ol|ul|blockquote|table)[^>]*data-lang="tr"[^>]*>.*?<\/(?:p|div|ol|ul|blockquote|table)>/s', $body, $trMatches);
                    preg_match_all('/<(?:p|div|ol|ul|blockquote|table)[^>]*data-lang="en"[^>]*>.*?<\/(?:p|div|ol|ul|blockquote|table)>/s', $body, $enMatches);

                    if (!empty($trMatches[0])) {
                        foreach ($trMatches[0] as $el) {
                            $inner = preg_replace('/^<[^>]+>|<\/[^>]+>$/s', '', $el);
                            $contentTr .= '<p>' . trim($inner) . '</p>';
                        }
                    }
                    if (!empty($enMatches[0])) {
                        foreach ($enMatches[0] as $el) {
                            $inner = preg_replace('/^<[^>]+>|<\/[^>]+>$/s', '', $el);
                            $contentEn .= '<p>' . trim($inner) . '</p>';
                        }
                    }

                    if (!$contentTr && !$contentEn) {
                        preg_match_all('/<(?:ol|ul)[^>]*>.*?<\/(?:ol|ul)>/s', $body, $listMatches);
                        if (!empty($listMatches[0])) {
                            $listHtml = implode('', $listMatches[0]);
                            $trItems = '';
                            $enItems = '';
                            preg_match_all('/<li[^>]*>(.*?)<\/li>/s', $listHtml, $liMatches);
                            foreach ($liMatches[1] as $liContent) {
                                if (preg_match('/data-lang="tr"[^>]*>(.*?)<\/span>/s', $liContent, $lt)) {
                                    $trItems .= '<li>' . trim($lt[1]) . '</li>';
                                }
                                if (preg_match('/data-lang="en"[^>]*>(.*?)<\/span>/s', $liContent, $le)) {
                                    $enItems .= '<li>' . trim($le[1]) . '</li>';
                                }
                            }
                            if ($trItems) $contentTr = '<ol>' . $trItems . '</ol>';
                            if ($enItems) $contentEn = '<ol>' . $enItems . '</ol>';
                        }
                    }

                    $i += 2;
                } else {
                    $i++;
                }

                if (!in_array($sectionKey, $existingKeys)) {
                    $imported[] = [
                        'key' => $sectionKey,
                        'title_tr' => trim($titleTr),
                        'title_en' => trim($titleEn),
                        'content_tr' => trim($contentTr),
                        'content_en' => trim($contentEn),
                    ];
                }
            } else {
                $preContent .= $part;
                $i++;
            }
        }

        if (empty($imported) && trim($preContent) && !in_array('content', $existingKeys)) {
            $trContent = '';
            $enContent = '';
            preg_match_all('/<(?:li|p|div)[^>]*data-lang="tr"[^>]*>(.*?)<\/(?:li|p|div)>/s', $preContent, $trM);
            preg_match_all('/<(?:li|p|div)[^>]*data-lang="en"[^>]*>(.*?)<\/(?:li|p|div)>/s', $preContent, $enM);
            if (!empty($trM[0])) $trContent = implode("\n", $trM[0]);
            if (!empty($enM[0])) $enContent = implode("\n", $enM[0]);
            if (!$trContent && !$enContent) {
                $trContent = trim(strip_tags($preContent, '<p><ul><ol><li><em><strong><a><br><div><blockquote>'));
                $enContent = $trContent;
            }
            $imported[] = [
                'key' => 'content',
                'title_tr' => $pages[$page] ?? '',
                'title_en' => '',
                'content_tr' => trim($trContent),
                'content_en' => trim($enContent),
            ];
        }

        if (!empty($imported)) {
            $insStmt = $pdo->prepare("INSERT INTO page_sections (page, section_key, title_tr, title_en, content_tr, content_en) VALUES (?,?,?,?,?,?)");
            foreach ($imported as $sec) {
                $insStmt->execute([$page, $sec['key'], $sec['title_tr'], $sec['title_en'], $sec['content_tr'], $sec['content_en']]);
            }
            $existingSections = $pdo->query("SELECT * FROM page_sections WHERE page = " . $pdo->quote($page) . " ORDER BY id")->fetchAll();
        }
    }
}

if ($page === 'index' && empty($existingSections)) {
    $indexSeeds = [
        ['index','quick_info_1','Tarih','Date','<p>4-5 Kasım 2026</p>','<p>November 4–5, 2026</p>'],
        ['index','quick_info_2','Yer','Venue','<p>Sakarya Üniversitesi</p>','<p>Sakarya University</p>'],
        ['index','quick_info_3','Son Bildiri','Paper Deadline','<p>29 Ekim 2026</p>','<p>October 29, 2026</p>'],
        ['index','quick_info_4','Kabul Bildirimi','Acceptance Notice','<p>1 Ekim 2026</p>','<p>October 1, 2026</p>'],
        ['index','countdown','Sempozyuma Kalan Süre','Time Until the Symposium','<p>4-5 Kasım 2026\'da Sakarya Üniversitesi\'nde buluşuyoruz. Yerinizi şimdiden ayırtın.</p>','<p>Join us on November 4–5, 2026 at Sakarya University. Reserve your place now.</p>'],
        ['index','cta','Sinema Araştırmalarına Katkı Sağlayın','Contribute to Film Research','<p>Bildirinizle veya katılımınızla bu akademik platformun bir parçası olun.</p>','<p>Be part of this academic platform with your paper or participation.</p>'],
        ['index','footer_about','Sempozyum (Footer)','Symposium (Footer)','<p>5. Uluslararası Film Araştırmaları Sempozyumu, sinema alanında uluslararası bir akademik platformdur. T.C. Kültür ve Turizm Bakanlığı Sinema Genel Müdürlüğü ve TÜBİTAK desteğiyle düzenlenmektedir.</p>','<p>The 5th International Film Studies Symposium is an international academic platform in the field of cinema, organized with the support of the General Directorate of Cinema and TÜBİTAK.</p>'],
    ];
    $seedStmt = $pdo->prepare("INSERT IGNORE INTO page_sections (page,section_key,title_tr,title_en,content_tr,content_en) VALUES (?,?,?,?,?,?)");
    foreach ($indexSeeds as $s) { $seedStmt->execute($s); }
    $existingSections = $pdo->query("SELECT * FROM page_sections WHERE page = " . $pdo->quote($page) . " ORDER BY id")->fetchAll();
}

$sections = $existingSections;
?>

<div class="panel">
  <h2 class="panel-title">Sayfa İçeriği — <span class="badge"><?= h($pages[$page] ?? $page) ?></span>
    <a href="../<?= h($page) ?>.html" target="_blank" class="btn btn-secondary btn-sm ml-auto">Sayfayı Gör ↗</a>
  </h2>
  <div style="background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius);padding:.85rem 1rem;margin-bottom:1.25rem;font-size:.85rem;color:var(--text2);line-height:1.55">
    <strong style="color:var(--accent)">Nasıl kullanılır?</strong><br>
    • Her bölüm (<code>SECTION</code>) sayfada bir başlık + paragraf grubudur.<br>
    • İçerik kutusunda <b>B</b> / <b>I</b> / <b>U</b> kalın/italik/altı çizili yapar.<br>
    • <b>Ara başlık</b> için metni seçip üstteki <em>Blok → Başlık 3 (ara başlık)</em> seçin.<br>
    • Madde işareti / numaralı liste / bağlantı için araç çubuğunu kullanın.<br>
    • <b>Kaydet</b> butonuna basınca değişiklikler yayına alınır.
  </div>

  <?php if ($page === 'kayit'): ?>
  <form class="content-form field-group" data-save="content" style="margin-bottom:1.25rem">
    <h3 class="field-group-title">Kayıt Ücretleri (TL)</h3>
    <div class="field-row">
      <?php foreach (['academic'=>['Akademisyen','500'],'graduate'=>['Lisansüstü Öğrenci','250'],'audience_free'=>['Ücretsiz Dinleyici','0'],'audience_certified'=>['Sertifikalı Dinleyici','200']] as $k => [$lbl, $default]):
        $fee = getContent($pdo, 'kayit', 'fees', $k, 'both'); ?>
      <div class="field"><label><?= $lbl ?></label><input type="text" data-page="kayit" data-section="fees" data-key="<?= $k ?>" data-lang="both" value="<?= h($fee !== '' ? $fee : $default) ?>"></div>
      <?php endforeach; ?>
    </div>
    <button type="submit" class="btn btn-primary btn-sm" style="margin-top:.75rem">Ücretleri Kaydet</button>
  </form>
  <?php endif; ?>

  <?php if (empty($sections)): ?>
  <div class="empty-state">
    <p>Bu sayfa için henüz section kaydı yok.</p>
    <button class="btn btn-primary" id="addSectionBtn">+ Yeni Section Ekle</button>
  </div>
  <?php else: ?>
  <div class="toolbar" style="margin-bottom:1rem">
    <button class="btn btn-primary btn-sm" id="addSectionBtn">+ Yeni Section Ekle</button>
  </div>
  <?php foreach ($sections as $sec): ?>
  <div class="field-group" style="margin-bottom:1.25rem" data-section-id="<?= (int)$sec['id'] ?>">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.75rem">
      <h3 class="field-group-title" style="margin:0">Section: <code><?= h($sec['section_key']) ?></code></h3>
      <div style="display:flex;gap:.5rem">
        <button class="btn btn-sm btn-primary section-save-btn" data-id="<?= (int)$sec['id'] ?>" data-csrf="<?= h($token) ?>">💾 Kaydet</button>
        <button class="btn btn-sm btn-danger section-delete-btn" data-id="<?= (int)$sec['id'] ?>" data-csrf="<?= h($token) ?>">🗑 Sil</button>
      </div>
    </div>
    <div class="field-row">
      <div class="field"><label>Başlık TR</label><input type="text" name="title_tr" value="<?= h($sec['title_tr']) ?>"></div>
      <div class="field"><label>Başlık EN</label><input type="text" name="title_en" value="<?= h($sec['title_en']) ?>"></div>
    </div>
    <div class="field-row" style="margin-top:.75rem">
      <div class="field">
        <label>İçerik TR <small style="color:var(--text3);font-weight:400;margin-left:.4rem">— Ara başlık için metni seçip "Blok → Başlık 3" kullanın. Kalın için <b>B</b>, italik için <i>I</i>.</small></label>
        <div class="rte-wrap">
          <div class="rte-toolbar">
            <button type="button" class="rte-btn" data-cmd="bold" title="Kalın (Ctrl+B)"><b>B</b></button>
            <button type="button" class="rte-btn" data-cmd="italic" title="İtalik (Ctrl+I)"><i>I</i></button>
            <button type="button" class="rte-btn" data-cmd="underline" title="Altı Çizili (Ctrl+U)"><u>U</u></button>
            <span class="rte-sep"></span>
            <select class="rte-select" data-cmd="fontSize" title="Punto">
              <option value="">Punto</option>
              <option value="1">Küçük</option>
              <option value="3">Normal</option>
              <option value="5">Büyük</option>
              <option value="7">Çok Büyük</option>
            </select>
            <select class="rte-select" data-cmd="formatBlock" title="Ara başlık için: metni seçin, sonra Başlık 3 / 4 seçin">
              <option value="">Blok</option>
              <option value="p">Paragraf</option>
              <option value="h3">Başlık 3 (ara başlık)</option>
              <option value="h4">Başlık 4 (küçük başlık)</option>
              <option value="blockquote">Alıntı</option>
            </select>
            <span class="rte-sep"></span>
            <button type="button" class="rte-btn" data-cmd="insertUnorderedList" title="Madde İşareti">•</button>
            <button type="button" class="rte-btn" data-cmd="insertOrderedList" title="Numaralı Liste">1.</button>
            <button type="button" class="rte-btn" data-cmd="createLink" title="Bağlantı">🔗</button>
            <button type="button" class="rte-btn" data-cmd="removeFormat" title="Biçimi Temizle">✕</button>
          </div>
          <div class="rte-editor" contenteditable="true" data-rte-for="content_tr"><?= $sec['content_tr'] ?></div>
          <textarea name="content_tr" style="display:none"><?= h($sec['content_tr']) ?></textarea>
        </div>
      </div>
      <div class="field">
        <label>İçerik EN <small style="color:var(--text3);font-weight:400;margin-left:.4rem">— Use Block → Heading 3 for subheadings.</small></label>
        <div class="rte-wrap">
          <div class="rte-toolbar">
            <button type="button" class="rte-btn" data-cmd="bold" title="Bold (Ctrl+B)"><b>B</b></button>
            <button type="button" class="rte-btn" data-cmd="italic" title="Italic (Ctrl+I)"><i>I</i></button>
            <button type="button" class="rte-btn" data-cmd="underline" title="Underline (Ctrl+U)"><u>U</u></button>
            <span class="rte-sep"></span>
            <select class="rte-select" data-cmd="fontSize" title="Font size">
              <option value="">Size</option>
              <option value="1">Small</option>
              <option value="3">Normal</option>
              <option value="5">Large</option>
              <option value="7">X-Large</option>
            </select>
            <select class="rte-select" data-cmd="formatBlock" title="Subheading: select text, then pick Heading 3 / 4">
              <option value="">Block</option>
              <option value="p">Paragraph</option>
              <option value="h3">Heading 3 (subheading)</option>
              <option value="h4">Heading 4 (small heading)</option>
              <option value="blockquote">Quote</option>
            </select>
            <span class="rte-sep"></span>
            <button type="button" class="rte-btn" data-cmd="insertUnorderedList" title="Bulleted list">•</button>
            <button type="button" class="rte-btn" data-cmd="insertOrderedList" title="Numbered list">1.</button>
            <button type="button" class="rte-btn" data-cmd="createLink" title="Link">🔗</button>
            <button type="button" class="rte-btn" data-cmd="removeFormat" title="Clear formatting">✕</button>
          </div>
          <div class="rte-editor" contenteditable="true" data-rte-for="content_en"><?= $sec['content_en'] ?></div>
          <textarea name="content_en" style="display:none"><?= h($sec['content_en']) ?></textarea>
        </div>
      </div>
    </div>
    <?php if ($page !== 'index'): ?>
    <div class="field" style="margin-top:.75rem">
      <label>Section Görseli</label>
      <?php if ($sec['image_path']): ?>
        <img src="../<?= h($sec['image_path']) ?>" style="max-height:80px;border-radius:8px;margin-bottom:.5rem;display:block">
      <?php endif; ?>
      <div class="drop-zone mini-drop" data-section-id="<?= (int)$sec['id'] ?>" data-field="image_path">
        <span>📤 Sürükle-bırak veya tıkla</span>
        <input type="file" accept="image/*" style="display:none">
      </div>
    </div>
    <?php endif; ?>
    <input type="hidden" name="image_path" value="<?= h($sec['image_path']) ?>">
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>
