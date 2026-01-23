MBDK – Newsletter Parsing Assignment

Overview
This task shows how newsletters from specific senders can be detected and processed to pull
out useful article information. The idea is to keep the solution simple, clear, and flexible,
so it can handle similar newsletters in the future without being tied to one fixed layout.

The script connects to the mailbox via IMAP (read-only) and extracts articles from the two newsletters.

Article data extracted
For each article, the script tries to extract:
- Headline or main text
- Category, if it exists
- Image URL, if it exists
- Date, if it exists

Restrictions followed
- Only plain PHP is used.
- No frameworks or external libraries.
- Emails are accessed in read-only mode only.

Files in this submission
- parse_newsletters.php : main script that identifies newsletters and extracts articles
- db_structure.md       : explanation of the database structure
- sample_insert.sql     : example SQL insert for the extracted data
