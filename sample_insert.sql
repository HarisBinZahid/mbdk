INSERT INTO newsletter_sources (source_key, name, created_at)
VALUES ('erhverv_morgan', 'Erhverv+Morgan', NOW());

INSERT INTO newsletter_articles
(source_id, headline, category, image_url, published_at, created_at)
VALUES
(1, 'Example headline', NULL, NULL, NULL, NOW());
