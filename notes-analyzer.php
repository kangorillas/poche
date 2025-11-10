#!/usr/bin/env php
<?php
/**
 * Notes Analyzer CLI - Import notes from multiple sources to Obsidian
 *
 * @category   poche
 * @author     NotesAnalyzer System
 * @copyright  2025
 * @license    http://www.wtfpl.net/ see COPYING file
 */

// Load required classes
require_once __DIR__ . '/inc/poche/NotesAnalyzer.class.php';
require_once __DIR__ . '/inc/poche/GoogleKeepImporter.class.php';
require_once __DIR__ . '/inc/poche/AppleNotesImporter.class.php';
require_once __DIR__ . '/inc/poche/GoogleTasksImporter.class.php';
require_once __DIR__ . '/inc/poche/ObsidianExporter.class.php';

/**
 * Print help message
 */
function printHelp()
{
    echo "\n";
    echo "═══════════════════════════════════════════════════════════════\n";
    echo "  Notes Analyzer - Multi-Source Import to Obsidian\n";
    echo "═══════════════════════════════════════════════════════════════\n\n";
    echo "Usage:\n";
    echo "  php notes-analyzer.php [options]\n\n";
    echo "Options:\n";
    echo "  --config=FILE          Path to configuration file (JSON)\n";
    echo "  --google-keep=PATH     Path to Google Keep Takeout directory\n";
    echo "  --apple-notes=PATH     Path to Apple Notes export directory\n";
    echo "  --google-tasks=PATH    Path to Google Tasks Takeout directory\n";
    echo "  --output=PATH          Output directory for Obsidian vault\n";
    echo "                         (default: ./obsidian-vault)\n";
    echo "  --help, -h             Show this help message\n";
    echo "  --list-sources         List supported import sources\n\n";
    echo "Examples:\n";
    echo "  # Import from Google Keep only\n";
    echo "  php notes-analyzer.php --google-keep=/path/to/keep --output=./my-vault\n\n";
    echo "  # Import from all sources\n";
    echo "  php notes-analyzer.php \\\n";
    echo "    --google-keep=/path/to/keep \\\n";
    echo "    --apple-notes=/path/to/notes \\\n";
    echo "    --google-tasks=/path/to/tasks \\\n";
    echo "    --output=./my-vault\n\n";
    echo "  # Import using configuration file\n";
    echo "  php notes-analyzer.php --config=config.json\n\n";
    echo "Configuration File Format (JSON):\n";
    echo "  {\n";
    echo "    \"output\": \"./obsidian-vault\",\n";
    echo "    \"sources\": {\n";
    echo "      \"google_keep\": \"/path/to/google/keep\",\n";
    echo "      \"apple_notes\": \"/path/to/apple/notes\",\n";
    echo "      \"google_tasks\": \"/path/to/google/tasks\"\n";
    echo "    }\n";
    echo "  }\n\n";
}

/**
 * List supported sources
 */
function listSources()
{
    echo "\n";
    echo "Supported Import Sources:\n";
    echo "═══════════════════════════════════════════════════════════════\n\n";

    $sources = NotesAnalyzer::getSupportedSources();
    foreach ($sources as $key => $description) {
        echo "  • {$key}\n";
        echo "    {$description}\n\n";
    }
}

/**
 * Parse command line arguments
 * @param array $argv Command line arguments
 * @return array Parsed options
 */
function parseArguments($argv)
{
    $options = array(
        'config' => null,
        'google_keep' => null,
        'apple_notes' => null,
        'google_tasks' => null,
        'output' => './obsidian-vault',
        'help' => false,
        'list_sources' => false
    );

    for ($i = 1; $i < count($argv); $i++) {
        $arg = $argv[$i];

        if ($arg === '--help' || $arg === '-h') {
            $options['help'] = true;
        } elseif ($arg === '--list-sources') {
            $options['list_sources'] = true;
        } elseif (strpos($arg, '--') === 0) {
            $parts = explode('=', $arg, 2);
            $key = substr($parts[0], 2);
            $value = isset($parts[1]) ? $parts[1] : true;

            if ($key === 'google-keep') {
                $options['google_keep'] = $value;
            } elseif ($key === 'apple-notes') {
                $options['apple_notes'] = $value;
            } elseif ($key === 'google-tasks') {
                $options['google_tasks'] = $value;
            } elseif (isset($options[$key])) {
                $options[$key] = $value;
            }
        }
    }

    return $options;
}

/**
 * Load configuration from file
 * @param string $configPath Path to config file
 * @return array Configuration
 */
function loadConfig($configPath)
{
    if (!file_exists($configPath)) {
        echo "Error: Configuration file not found: {$configPath}\n";
        exit(1);
    }

    $content = file_get_contents($configPath);
    $config = json_decode($content, true);

    if ($config === null) {
        echo "Error: Invalid JSON in configuration file\n";
        exit(1);
    }

    return $config;
}

/**
 * Validate sources
 * @param array $sources Sources to validate
 * @return bool True if all valid
 */
function validateSources($sources)
{
    $hasErrors = false;

    foreach ($sources as $type => $path) {
        if (!NotesAnalyzer::validateSource($path)) {
            echo "Error: Source not found or not readable: {$path} ({$type})\n";
            $hasErrors = true;
        }
    }

    return !$hasErrors;
}

/**
 * Main execution
 */
function main($argv)
{
    echo "\n";
    echo "╔═══════════════════════════════════════════════════════════════╗\n";
    echo "║           Notes Analyzer - Multi-Source Importer             ║\n";
    echo "╚═══════════════════════════════════════════════════════════════╝\n";

    // Parse command line arguments
    $options = parseArguments($argv);

    // Handle help
    if ($options['help']) {
        printHelp();
        exit(0);
    }

    // Handle list sources
    if ($options['list_sources']) {
        listSources();
        exit(0);
    }

    // Load configuration from file if provided
    if ($options['config']) {
        $config = loadConfig($options['config']);
        $options['output'] = isset($config['output']) ? $config['output'] : $options['output'];

        if (isset($config['sources'])) {
            foreach ($config['sources'] as $type => $path) {
                $options[$type] = $path;
            }
        }
    }

    // Build sources array
    $sources = array();
    if ($options['google_keep']) {
        $sources['google_keep'] = $options['google_keep'];
    }
    if ($options['apple_notes']) {
        $sources['apple_notes'] = $options['apple_notes'];
    }
    if ($options['google_tasks']) {
        $sources['google_tasks'] = $options['google_tasks'];
    }

    // Check if we have any sources
    if (empty($sources)) {
        echo "Error: No import sources specified.\n";
        echo "Use --help for usage information.\n\n";
        exit(1);
    }

    // Validate sources
    echo "\nValidating sources...\n";
    if (!validateSources($sources)) {
        echo "\nValidation failed. Please check your paths.\n\n";
        exit(1);
    }
    echo "✓ All sources validated\n";

    // Create analyzer
    try {
        $analyzer = new NotesAnalyzer($options['output']);

        // Run import
        echo "\n";
        $stats = $analyzer->import($sources);

        // Show results
        echo "\n";
        echo "╔═══════════════════════════════════════════════════════════════╗\n";
        echo "║                     Import Completed!                         ║\n";
        echo "╚═══════════════════════════════════════════════════════════════╝\n";
        echo "\nYour Obsidian vault is ready at:\n";
        echo "  → " . realpath($options['output']) . "\n\n";
        echo "Next steps:\n";
        echo "  1. Open Obsidian\n";
        echo "  2. Select 'Open folder as vault'\n";
        echo "  3. Navigate to the output directory above\n";
        echo "  4. Start exploring your imported notes!\n\n";

        exit(0);
    } catch (Exception $e) {
        echo "\nError: " . $e->getMessage() . "\n";
        echo $e->getTraceAsString() . "\n\n";
        exit(1);
    }
}

// Run main function
main($argv);
