<?php
/**
 * NotesAnalyzer - Multi-source notes import to Obsidian
 *
 * @category   poche
 * @author     NotesAnalyzer System
 * @copyright  2025
 * @license    http://www.wtfpl.net/ see COPYING file
 */

class NotesAnalyzer
{
    private $importers = array();
    private $exporter;
    private $outputDir;
    private $stats = array(
        'total_imported' => 0,
        'google_keep' => 0,
        'apple_notes' => 0,
        'google_tasks' => 0,
        'errors' => array()
    );

    /**
     * Constructor
     * @param string $outputDir Base directory for Obsidian vault
     */
    public function __construct($outputDir = './obsidian-vault')
    {
        $this->outputDir = $outputDir;
        $this->initializeImporters();
        $this->exporter = new ObsidianExporter($outputDir);
    }

    /**
     * Initialize all importers
     */
    private function initializeImporters()
    {
        $this->importers = array(
            'google_keep' => new GoogleKeepImporter(),
            'apple_notes' => new AppleNotesImporter(),
            'google_tasks' => new GoogleTasksImporter()
        );
    }

    /**
     * Run the full import process
     * @param array $sources Array of source configurations
     * @return array Import statistics
     */
    public function import($sources)
    {
        echo "Starting Notes Analyzer Import Process...\n";
        echo "Output directory: {$this->outputDir}\n\n";

        // Create output directory structure
        $this->exporter->createDirectoryStructure();

        // Process each source
        foreach ($sources as $sourceType => $sourcePath) {
            if (isset($this->importers[$sourceType])) {
                echo "Processing {$sourceType}...\n";
                try {
                    $notes = $this->importers[$sourceType]->import($sourcePath);
                    $this->stats[$sourceType] = count($notes);
                    $this->stats['total_imported'] += count($notes);

                    // Export to Obsidian
                    $this->exporter->export($notes, $sourceType);
                    echo "  ✓ Imported " . count($notes) . " items from {$sourceType}\n";
                } catch (Exception $e) {
                    $this->stats['errors'][] = "{$sourceType}: " . $e->getMessage();
                    echo "  ✗ Error importing {$sourceType}: " . $e->getMessage() . "\n";
                }
            } else {
                echo "  ✗ Unknown source type: {$sourceType}\n";
            }
        }

        echo "\nImport Complete!\n";
        $this->printStatistics();

        return $this->stats;
    }

    /**
     * Print import statistics
     */
    private function printStatistics()
    {
        echo "\n=== Import Statistics ===\n";
        echo "Total items imported: {$this->stats['total_imported']}\n";
        echo "  - Google Keep: {$this->stats['google_keep']}\n";
        echo "  - Apple Notes: {$this->stats['apple_notes']}\n";
        echo "  - Google Tasks: {$this->stats['google_tasks']}\n";

        if (count($this->stats['errors']) > 0) {
            echo "\nErrors encountered:\n";
            foreach ($this->stats['errors'] as $error) {
                echo "  - {$error}\n";
            }
        }

        echo "\nObsidian vault location: {$this->outputDir}\n";
    }

    /**
     * Get statistics
     * @return array Statistics data
     */
    public function getStatistics()
    {
        return $this->stats;
    }

    /**
     * Validate source file/directory exists
     * @param string $path Path to validate
     * @return bool
     */
    public static function validateSource($path)
    {
        return file_exists($path) && is_readable($path);
    }

    /**
     * Get supported import sources
     * @return array List of supported sources
     */
    public static function getSupportedSources()
    {
        return array(
            'google_keep' => 'Google Keep (JSON from Google Takeout)',
            'apple_notes' => 'Apple Notes (HTML/TXT exports)',
            'google_tasks' => 'Google Tasks (JSON from Google Takeout)'
        );
    }
}
