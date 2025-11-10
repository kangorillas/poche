<?php
/**
 * GoogleKeepImporter - Import notes from Google Keep
 *
 * Supports Google Takeout JSON format
 *
 * @category   poche
 * @author     NotesAnalyzer System
 * @copyright  2025
 * @license    http://www.wtfpl.net/ see COPYING file
 */

class GoogleKeepImporter
{
    /**
     * Import notes from Google Keep export
     * @param string $sourcePath Path to Google Keep Takeout directory or JSON file
     * @return array Array of standardized note objects
     * @throws Exception if import fails
     */
    public function import($sourcePath)
    {
        if (!file_exists($sourcePath)) {
            throw new Exception("Source path does not exist: {$sourcePath}");
        }

        $notes = array();

        // Check if it's a directory (Takeout format) or single JSON file
        if (is_dir($sourcePath)) {
            $notes = $this->importFromDirectory($sourcePath);
        } elseif (is_file($sourcePath) && pathinfo($sourcePath, PATHINFO_EXTENSION) === 'json') {
            $note = $this->parseJsonFile($sourcePath);
            if ($note) {
                $notes[] = $note;
            }
        } else {
            throw new Exception("Invalid Google Keep source: must be directory or .json file");
        }

        return $notes;
    }

    /**
     * Import all JSON files from a directory
     * @param string $dirPath Directory path
     * @return array Array of notes
     */
    private function importFromDirectory($dirPath)
    {
        $notes = array();
        $files = $this->scanDirectoryRecursive($dirPath, '*.json');

        foreach ($files as $file) {
            try {
                $note = $this->parseJsonFile($file);
                if ($note) {
                    $notes[] = $note;
                }
            } catch (Exception $e) {
                // Skip files that can't be parsed
                error_log("Skipping file {$file}: " . $e->getMessage());
            }
        }

        return $notes;
    }

    /**
     * Parse a Google Keep JSON file
     * @param string $filePath Path to JSON file
     * @return array|null Standardized note object or null
     */
    private function parseJsonFile($filePath)
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new Exception("Cannot read file: {$filePath}");
        }

        $data = json_decode($content, true);
        if ($data === null) {
            throw new Exception("Invalid JSON in file: {$filePath}");
        }

        // Skip if this is not a note (could be metadata)
        if (!isset($data['title']) && !isset($data['textContent'])) {
            return null;
        }

        // Standardize the note format
        $note = array(
            'source' => 'google_keep',
            'title' => isset($data['title']) ? $data['title'] : 'Untitled',
            'content' => isset($data['textContent']) ? $data['textContent'] : '',
            'created' => $this->parseTimestamp($data, 'createdTimestampUsec'),
            'modified' => $this->parseTimestamp($data, 'userEditedTimestampUsec'),
            'archived' => isset($data['isArchived']) ? $data['isArchived'] : false,
            'trashed' => isset($data['isTrashed']) ? $data['isTrashed'] : false,
            'pinned' => isset($data['isPinned']) ? $data['isPinned'] : false,
            'color' => isset($data['color']) ? $data['color'] : 'DEFAULT',
            'labels' => array(),
            'attachments' => array(),
            'list_items' => array(),
            'raw_data' => $data
        );

        // Extract labels (tags)
        if (isset($data['labels']) && is_array($data['labels'])) {
            foreach ($data['labels'] as $label) {
                if (isset($label['name'])) {
                    $note['labels'][] = $label['name'];
                }
            }
        }

        // Extract list items (for checklist notes)
        if (isset($data['listContent']) && is_array($data['listContent'])) {
            foreach ($data['listContent'] as $item) {
                $note['list_items'][] = array(
                    'text' => isset($item['text']) ? $item['text'] : '',
                    'checked' => isset($item['isChecked']) ? $item['isChecked'] : false
                );
            }
        }

        // Extract attachments
        if (isset($data['attachments']) && is_array($data['attachments'])) {
            foreach ($data['attachments'] as $attachment) {
                $note['attachments'][] = array(
                    'filePath' => isset($attachment['filePath']) ? $attachment['filePath'] : '',
                    'mimetype' => isset($attachment['mimetype']) ? $attachment['mimetype'] : ''
                );
            }
        }

        return $note;
    }

    /**
     * Parse timestamp from microseconds to ISO 8601 format
     * @param array $data Data array
     * @param string $key Key for timestamp
     * @return string ISO 8601 formatted timestamp
     */
    private function parseTimestamp($data, $key)
    {
        if (!isset($data[$key])) {
            return date('c'); // Current time as fallback
        }

        // Convert microseconds to seconds
        $timestamp = intval($data[$key]) / 1000000;
        return date('c', $timestamp);
    }

    /**
     * Recursively scan directory for files matching pattern
     * @param string $dir Directory path
     * @param string $pattern File pattern (e.g., '*.json')
     * @return array Array of file paths
     */
    private function scanDirectoryRecursive($dir, $pattern)
    {
        $files = array();
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && fnmatch($pattern, $file->getFilename())) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    /**
     * Get import statistics from a source
     * @param string $sourcePath Source path
     * @return array Statistics
     */
    public function getSourceStatistics($sourcePath)
    {
        if (!file_exists($sourcePath)) {
            return array('error' => 'Path does not exist');
        }

        $stats = array(
            'total_files' => 0,
            'json_files' => 0,
            'attachments' => 0
        );

        if (is_dir($sourcePath)) {
            $files = $this->scanDirectoryRecursive($sourcePath, '*');
            $stats['total_files'] = count($files);
            $stats['json_files'] = count(array_filter($files, function($f) {
                return pathinfo($f, PATHINFO_EXTENSION) === 'json';
            }));
        } else {
            $stats['total_files'] = 1;
            $stats['json_files'] = 1;
        }

        return $stats;
    }
}
