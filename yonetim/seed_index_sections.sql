INSERT INTO page_sections (page, section_key, title_tr, title_en, content_tr, content_en) VALUES
('index', 'quick_info_1', 'Tarih', 'Date', '<p>4-5 Kasım 2026</p>', '<p>November 4–5, 2026</p>'),
('index', 'quick_info_2', 'Yer', 'Venue', '<p>Sakarya Üniversitesi</p>', '<p>Sakarya University</p>'),
('index', 'quick_info_3', 'Son Bildiri', 'Paper Deadline', '<p>15 Eylül 2026</p>', '<p>September 15, 2026</p>'),
('index', 'quick_info_4', 'Kabul Bildirimi', 'Acceptance Notice', '<p>1 Ekim 2026</p>', '<p>October 1, 2026</p>'),
('index', 'countdown', 'Sempozyuma Kalan Süre', 'Time Until the Symposium', '<p>4-5 Kasım 2026''da Sakarya Üniversitesi''nde buluşuyoruz. Yerinizi şimdiden ayırtın.</p>', '<p>Join us on November 4–5, 2026 at Sakarya University. Reserve your place now.</p>'),
('index', 'cta', 'Sinema Araştırmalarına Katkı Sağlayın', 'Contribute to Film Research', '<p>Bildirinizle veya katılımınızla bu akademik platformun bir parçası olun.</p>', '<p>Be part of this academic platform with your paper or participation.</p>'),
('index', 'footer_about', 'Sempozyum', 'Symposium', '<p>5. Uluslararası Film Araştırmaları Sempozyumu, sinema alanında uluslararası bir akademik platformdur. T.C. Kültür ve Turizm Bakanlığı Sinema Genel Müdürlüğü ve TÜBİTAK desteğiyle düzenlenmektedir.</p>', '<p>The 5th International Film Studies Symposium is an international academic platform in the field of cinema, organized with the support of the General Directorate of Cinema and TÜBİTAK.</p>')
ON DUPLICATE KEY UPDATE title_tr=VALUES(title_tr), title_en=VALUES(title_en);
