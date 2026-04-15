<?php
// Don't block image/file access - only prevent directory listing
// This index.php should not be accessed directly if proper files exist
// If this file is accessed, it means a real file wasn't found
header("HTTP/1.0 404 Not Found");
header("Content-Type: text/plain");
exit('File not found.');
?>
