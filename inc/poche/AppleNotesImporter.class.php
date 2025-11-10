<?php
/**
 * AppleNotesImporter - Import notes from Apple Notes
 *
 * Supports HTML and plain text exports from Apple Notes
 *
 * @category   poche
 * @author     NotesAnalyzer System
 * @copyright  2025
 * @license    http://www.wtfpl.net/ see COPYING file
 */

class AppleNotesImporter
{
    /**
     * Import notes from Apple Notes export
     * @param string $sourcePath Path to Apple Notes export directory or file
     * @return array Array of standardized note objects
     * @throws Exception if import fails
     */
    public function import($sourcePath)
    {
        if (!file_exists($sourcePath)) {
            throw new Exception("Source path does not exist: {$sourcePath}");
        }

        $notes = array();

        // Check if it's a directory or single file
        if (is_dir($sourcePath)) {
            $notes = $this->importFromDirectory($sourcePath);
        } elseif (is_file($sourcePath)) {
            $note = $this->parseFile($sourcePath);
            if ($note) {
                $notes[] = $note;
            }
        } else {
            throw new Exception("Invalid Apple Notes source: must be directory or file");
        }

        return $notes;
    }

    /**
     * Import all supported files from a directory
     * @param string $dirPath Directory path
     * @return array Array of notes
     */
    private function importFromDirectory($dirPath)
    {
        $notes = array();
        $supportedExtensions = array('html', 'htm', 'txt', 'md');

        $files = $this->scanDirectoryRecursive($dirPath, $supportedExtensions);

        foreach ($files as $file) {
            try {
                $note = $this->parseFile($file);
                if ($note) {
                    $notes[] = $note;
                }
            } catch (Exception $e) {
                error_log("Skipping file {$file}: " . $e->getMessage());
            }
        }

        return $notes;
    }

    /**
     * Parse an Apple Notes export file
     * @param string $filePath Path to file
     * @return array|null Standardized note object or null
     */
    private function parseFile($filePath)
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new Exception("Cannot read file: {$filePath}");
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $filename = pathinfo($filePath, PATHINFO_FILENAME);

        // Get file modification time
        $modified = date('c', filemtime($filePath));
        $created = date('c', filectime($filePath));

        $note = array(
            'source' => 'apple_notes',
            'title' => $this->extractTitle($content, $extension, $filename),
            'content' => '',
            'html_content' => '',
            'created' => $created,
            'modified' => $modified,
            'archived' => false,
            'trashed' => false,
            'pinned' => false,
            'folder' => $this->extractFolderFromPath($filePath),
            'labels' => array(),
            'attachments' => array(),
            'original_file' => $filePath
        );

        // Parse based on file type
        switch ($extension) {
            case 'html':
            case 'htm':
                $this->parseHtmlContent($content, $note);
                break;
            case 'txt':
                $note['content'] = $content;
                break;
            case 'md':
                $note['content'] = $content;
                break;
            default:
                $note['content'] = $content;
        }

        // Extract hashtags as labels
        $note['labels'] = $this->extractHashtags($note['content']);

        return $note;
    }

    /**
     * Parse HTML content and extract structured data
     * @param string $html HTML content
     * @param array &$note Note array to populate
     */
    private function parseHtmlContent($html, &$note)
    {
        $note['html_content'] = $html;

        // Try to use DOMDocument for better parsing
        if (class_exists('DOMDocument')) {
            $dom = new DOMDocument();
            // Suppress warnings for malformed HTML
            @$dom->loadHTML($html);

            // Extract text content
            $body = $dom->getElementsByTagName('body')->item(0);
            if ($body) {
                $note['content'] = $this->getTextContent($body);
            } else {
                $note['content'] = strip_tags($html);
            }

            // Extract images as attachments
            $images = $dom->getElementsByTagName('img');
            foreach ($images as $img) {
                $src = $img->getAttribute('src');
                if ($src) {
                    $note['attachments'][] = array(
                        'type' => 'image',
                        'src' => $src,
                        'alt' => $img->getAttribute('alt')
                    );
                }
            }

            // Extract links
            $links = $dom->getElementsByTagName('a');
            $note['links'] = array();
            foreach ($links as $link) {
                $href = $link->getAttribute('href');
                if ($href) {
                    $note['links'][] = array(
                        'url' => $href,
                        'text' => $link->textContent
                    );
                }
            }
        } else {
            // Fallback to simple strip_tags
            $note['content'] = strip_tags($html);
        }
    }

    /**
     * Extract text content from DOM node recursively
     * @param DOMNode $node DOM node
     * @return string Text content
     */
    private function getTextContent($node)
    {
        $text = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text .= $child->textContent;
            } elseif ($child->nodeType === XML_ELEMENT_NODE) {
                // Add newlines for block elements
                if (in_array($child->nodeName, array('p', 'div', 'br', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'))) {
                    $text .= "\n" . $this->getTextContent($child) . "\n";
                } else {
                    $text .= $this->getTextContent($child);
                }
            }
        }
        return $text;
    }

    /**
     * Extract title from content or use filename
     * @param string $content File content
     * @param string $extension File extension
     * @param string $filename Filename without extension
     * @return string Title
     */
    private function extractTitle($content, $extension, $filename)
    {
        // Try to extract from content
        if ($extension === 'html' || $extension === 'htm') {
            // Try to get <title> tag
            if (preg_match('/<title>(.*?)<\/title>/i', $content, $matches)) {
                return trim($matches[1]);
            }
            // Try to get first <h1>
            if (preg_match('/<h1[^>]*>(.*?)<\/h1>/i', $content, $matches)) {
                return trim(strip_tags($matches[1]));
            }
        } elseif ($extension === 'md') {
            // Try to get first heading
            if (preg_match('/^#\s+(.+)$/m', $content, $matches)) {
                return trim($matches[1]);
            }
        }

        // Try to get first line
        $lines = explode("\n", trim($content));
        if (!empty($lines[0])) {
            $firstLine = trim(strip_tags($lines[0]));
            if (strlen($firstLine) > 0 && strlen($firstLine) < 100) {
                return $firstLine;
            }
        }

        // Fallback to filename
        return $filename;
    }

    /**
     * Extract folder from file path
     * @param string $filePath Full file path
     * @return string Folder name or empty string
     */
    private function extractFolderFromPath($filePath)
    {
        $dirname = dirname($filePath);
        $basename = basename($dirname);
        return $basename !== '.' ? $basename : '';
    }

    /**
     * Extract hashtags from content
     * @param string $content Content to parse
     * @return array Array of hashtags (without # symbol)
     */
    private function extractHashtags($content)
    {
        $hashtags = array();
        if (preg_match_all('/#([a-zA-Z0-9_]+)/', $content, $matches)) {
            $hashtags = array_unique($matches[1]);
        }
        return array_values($hashtags);
    }

    /**
     * Recursively scan directory for files with specific extensions
     * @param string $dir Directory path
     * @param array $extensions Array of extensions (without dot)
     * @return array Array of file paths
     */
    private function scanDirectoryRecursive($dir, $extensions)
    {
        $files = array();
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $ext = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
                if (in_array($ext, $extensions)) {
                    $files[] = $file->getPathname();
                }
            }
        }

        return $files;
    }
}
