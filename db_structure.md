Database Structure

The data can be stored using two tables.

1. newsletter_sources
Stores each newsletter sender.

- id (PK)
- source_key (e.g. erhverv_morgan)
- name
- created_at

2. newsletter_articles
Stores extracted articles.

- id (PK)
- source_id (FK)
- headline
- category (nullable)
- image_url (nullable)
- published_at (nullable)
- created_at

Relationship:
One newsletter source can have many articles (one to many).
