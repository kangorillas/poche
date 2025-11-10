<?php
/**
 * GoogleTasksImporter - Import tasks from Google Tasks
 *
 * Supports Google Takeout JSON format for Google Tasks
 *
 * @category   poche
 * @author     NotesAnalyzer System
 * @copyright  2025
 * @license    http://www.wtfpl.net/ see COPYING file
 */

class GoogleTasksImporter
{
    /**
     * Import tasks from Google Tasks export
     * @param string $sourcePath Path to Google Tasks Takeout directory or JSON file
     * @return array Array of standardized task objects
     * @throws Exception if import fails
     */
    public function import($sourcePath)
    {
        if (!file_exists($sourcePath)) {
            throw new Exception("Source path does not exist: {$sourcePath}");
        }

        $tasks = array();

        // Check if it's a directory (Takeout format) or single JSON file
        if (is_dir($sourcePath)) {
            $tasks = $this->importFromDirectory($sourcePath);
        } elseif (is_file($sourcePath) && pathinfo($sourcePath, PATHINFO_EXTENSION) === 'json') {
            $parsedTasks = $this->parseJsonFile($sourcePath);
            $tasks = array_merge($tasks, $parsedTasks);
        } else {
            throw new Exception("Invalid Google Tasks source: must be directory or .json file");
        }

        return $tasks;
    }

    /**
     * Import all JSON files from a directory
     * @param string $dirPath Directory path
     * @return array Array of tasks
     */
    private function importFromDirectory($dirPath)
    {
        $tasks = array();
        $files = $this->scanDirectoryRecursive($dirPath, '*.json');

        foreach ($files as $file) {
            try {
                $parsedTasks = $this->parseJsonFile($file);
                $tasks = array_merge($tasks, $parsedTasks);
            } catch (Exception $e) {
                error_log("Skipping file {$file}: " . $e->getMessage());
            }
        }

        return $tasks;
    }

    /**
     * Parse a Google Tasks JSON file
     * @param string $filePath Path to JSON file
     * @return array Array of standardized task objects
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

        $tasks = array();

        // Google Tasks export can have different formats
        // Format 1: Array of task lists
        if (isset($data['items']) && is_array($data['items'])) {
            $listTitle = isset($data['title']) ? $data['title'] : 'Default List';
            foreach ($data['items'] as $item) {
                $task = $this->parseTaskItem($item, $listTitle);
                if ($task) {
                    $tasks[] = $task;
                }
            }
        }
        // Format 2: Single task list
        elseif (isset($data['tasks']) && is_array($data['tasks'])) {
            $listTitle = isset($data['name']) ? $data['name'] : 'Default List';
            foreach ($data['tasks'] as $item) {
                $task = $this->parseTaskItem($item, $listTitle);
                if ($task) {
                    $tasks[] = $task;
                }
            }
        }
        // Format 3: Direct array of tasks
        elseif (is_array($data) && !empty($data)) {
            // Check if first element looks like a task
            $firstItem = reset($data);
            if (is_array($firstItem) && (isset($firstItem['title']) || isset($firstItem['task']))) {
                foreach ($data as $item) {
                    $task = $this->parseTaskItem($item, 'Default List');
                    if ($task) {
                        $tasks[] = $task;
                    }
                }
            }
        }

        return $tasks;
    }

    /**
     * Parse a single task item
     * @param array $item Task data
     * @param string $listTitle Task list title
     * @return array|null Standardized task object or null
     */
    private function parseTaskItem($item, $listTitle)
    {
        if (!is_array($item)) {
            return null;
        }

        // Extract title (different possible keys)
        $title = '';
        if (isset($item['title'])) {
            $title = $item['title'];
        } elseif (isset($item['task'])) {
            $title = $item['task'];
        } elseif (isset($item['summary'])) {
            $title = $item['summary'];
        }

        if (empty($title)) {
            return null; // Skip tasks without title
        }

        // Standardize the task format
        $task = array(
            'source' => 'google_tasks',
            'title' => $title,
            'content' => isset($item['notes']) ? $item['notes'] : '',
            'list' => $listTitle,
            'created' => $this->parseDate($item, 'created'),
            'modified' => $this->parseDate($item, 'updated'),
            'due' => $this->parseDate($item, 'due'),
            'completed' => $this->parseDate($item, 'completed'),
            'status' => $this->determineStatus($item),
            'archived' => false,
            'trashed' => false,
            'parent' => isset($item['parent']) ? $item['parent'] : null,
            'position' => isset($item['position']) ? $item['position'] : '',
            'links' => array(),
            'raw_data' => $item
        );

        // Extract links from notes
        if (!empty($task['content'])) {
            $task['links'] = $this->extractLinks($task['content']);
        }

        // Extract subtasks if present
        if (isset($item['subtasks']) && is_array($item['subtasks'])) {
            $task['subtasks'] = array();
            foreach ($item['subtasks'] as $subtask) {
                $task['subtasks'][] = $this->parseTaskItem($subtask, $listTitle);
            }
        }

        return $task;
    }

    /**
     * Determine task status
     * @param array $item Task item
     * @return string Status (completed, needs_action, cancelled)
     */
    private function determineStatus($item)
    {
        if (isset($item['status'])) {
            return strtolower($item['status']);
        }

        if (isset($item['completed']) && !empty($item['completed'])) {
            return 'completed';
        }

        if (isset($item['deleted']) && $item['deleted'] === true) {
            return 'cancelled';
        }

        return 'needs_action';
    }

    /**
     * Parse date from various formats
     * @param array $data Data array
     * @param string $key Key for date field
     * @return string|null ISO 8601 formatted date or null
     */
    private function parseDate($data, $key)
    {
        if (!isset($data[$key]) || empty($data[$key])) {
            return null;
        }

        $dateString = $data[$key];

        // Try to parse as timestamp (milliseconds)
        if (is_numeric($dateString)) {
            $timestamp = intval($dateString);
            // If it looks like milliseconds
            if ($timestamp > 10000000000) {
                $timestamp = $timestamp / 1000;
            }
            return date('c', $timestamp);
        }

        // Try to parse as RFC3339/ISO8601 date
        $timestamp = strtotime($dateString);
        if ($timestamp !== false) {
            return date('c', $timestamp);
        }

        return null;
    }

    /**
     * Extract URLs from text
     * @param string $text Text content
     * @return array Array of URLs
     */
    private function extractLinks($text)
    {
        $links = array();
        $pattern = '/https?:\/\/[^\s]+/i';
        if (preg_match_all($pattern, $text, $matches)) {
            $links = array_unique($matches[0]);
        }
        return array_values($links);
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
     * Get task statistics by list
     * @param array $tasks Array of tasks
     * @return array Statistics grouped by list
     */
    public function getTaskStatistics($tasks)
    {
        $stats = array(
            'total' => count($tasks),
            'completed' => 0,
            'needs_action' => 0,
            'by_list' => array()
        );

        foreach ($tasks as $task) {
            // Count by status
            if ($task['status'] === 'completed') {
                $stats['completed']++;
            } elseif ($task['status'] === 'needs_action') {
                $stats['needs_action']++;
            }

            // Count by list
            $list = $task['list'];
            if (!isset($stats['by_list'][$list])) {
                $stats['by_list'][$list] = array(
                    'total' => 0,
                    'completed' => 0,
                    'needs_action' => 0
                );
            }
            $stats['by_list'][$list]['total']++;
            if ($task['status'] === 'completed') {
                $stats['by_list'][$list]['completed']++;
            } elseif ($task['status'] === 'needs_action') {
                $stats['by_list'][$list]['needs_action']++;
            }
        }

        return $stats;
    }
}
