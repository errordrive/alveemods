# Temporary Upload Directory

This directory stores chunks during the upload process.

## Automatic Cleanup
- Chunks are automatically deleted after merge
- Failed uploads are cleaned up after 24 hours
- No manual maintenance required

## Permissions
Ensure this directory has write permissions (755 or 777)

## Security
Do not place index.php here - uploads/ already has one that blocks directory listing
