# Notes Analyzer - Multi-Source Import to Obsidian

A powerful tool to import and consolidate notes from Google Keep, Apple Notes, and Google Tasks into a beautifully organized Obsidian vault.

## 🌟 Features

- **Multi-Source Import**: Seamlessly import from:
  - Google Keep (JSON format from Google Takeout)
  - Apple Notes (HTML/TXT exports)
  - Google Tasks (JSON format from Google Takeout)

- **Obsidian-Optimized Output**:
  - Markdown files with YAML frontmatter
  - Automatic tag extraction and organization
  - Structured folder hierarchy by source
  - Index files for easy navigation
  - Proper internal linking support

- **Smart Organization**:
  - Google Keep: Organized by labels, pinned status, and archived status
  - Apple Notes: Organized by folder structure
  - Google Tasks: Organized by task list and completion status

- **Metadata Preservation**:
  - Creation and modification dates
  - Tags and labels
  - Completion status for tasks
  - Attachments and links
  - Priority and color information

## 📋 Requirements

- PHP 5.2.0 or higher
- Command line access
- Export data from your note-taking services

## 🚀 Quick Start

### 1. Export Your Data

#### Google Keep (via Google Takeout)
1. Go to [Google Takeout](https://takeout.google.com/)
2. Select "Keep" only
3. Choose export format: JSON
4. Download and extract your data

#### Apple Notes
1. Open Notes app on macOS
2. Select notes you want to export
3. File → Export as HTML or Export as PDF
4. Save to a folder

#### Google Tasks (via Google Takeout)
1. Go to [Google Takeout](https://takeout.google.com/)
2. Select "Tasks" only
3. Choose export format: JSON
4. Download and extract your data

### 2. Run the Analyzer

#### Basic Usage

```bash
# Import from a single source
php notes-analyzer.php --google-keep=/path/to/keep --output=./my-vault

# Import from all sources
php notes-analyzer.php \
  --google-keep=/path/to/keep \
  --apple-notes=/path/to/notes \
  --google-tasks=/path/to/tasks \
  --output=./my-vault
```

#### Using Configuration File

Create a `config.json` file:

```json
{
  "output": "./my-obsidian-vault",
  "sources": {
    "google_keep": "/Users/username/Downloads/Takeout/Keep",
    "apple_notes": "/Users/username/Documents/AppleNotesExport",
    "google_tasks": "/Users/username/Downloads/Takeout/Tasks"
  }
}
```

Then run:

```bash
php notes-analyzer.php --config=config.json
```

### 3. Open in Obsidian

1. Open Obsidian
2. Click "Open folder as vault"
3. Select the output directory
4. Start exploring your notes!

## 📁 Output Structure

Your Obsidian vault will be organized as follows:

```
obsidian-vault/
├── Index.md                      # Main vault index
├── .obsidian/                    # Obsidian configuration
│   ├── app.json
│   └── appearance.json
├── Google Keep/                  # Google Keep notes
│   ├── Index.md
│   ├── Pinned/
│   ├── Archived/
│   └── [Label Folders]/
├── Apple Notes/                  # Apple Notes
│   ├── Index.md
│   └── [Folder Hierarchy]/
├── Google Tasks/                 # Google Tasks
│   ├── Index.md
│   ├── [List Name]/
│   │   ├── Active/
│   │   └── Completed/
├── Archive/                      # Archived items
└── Attachments/                  # Media and files
```

## 📝 Note Format

Each note is exported as a Markdown file with YAML frontmatter:

```markdown
---
title: "My Important Note"
source: google_keep
created: 2024-01-15T10:30:00+00:00
modified: 2024-01-20T14:45:00+00:00
tags:
  - work
  - important
archived: false
pinned: true
---

# My Important Note

This is the content of my note...

- [x] Completed task item
- [ ] Pending task item

## Links
- https://example.com
```

## 🛠️ Command Line Options

```
--config=FILE          Path to configuration file (JSON)
--google-keep=PATH     Path to Google Keep Takeout directory
--apple-notes=PATH     Path to Apple Notes export directory
--google-tasks=PATH    Path to Google Tasks Takeout directory
--output=PATH          Output directory for Obsidian vault
--help, -h             Show help message
--list-sources         List supported import sources
```

## 🎯 Use Cases

### Personal Knowledge Base
Consolidate all your scattered notes into a single, searchable Obsidian vault.

### Migration to Obsidian
Seamlessly migrate from multiple note-taking apps to Obsidian without losing data.

### Backup and Archive
Create a well-organized backup of your notes in a future-proof markdown format.

### Cross-Platform Consolidation
Combine notes from Apple ecosystem and Google ecosystem into one place.

## ⚙️ Advanced Configuration

### Custom Folder Structure

You can modify the folder structure by editing the `ObsidianExporter.class.php`:

```php
private $directoryStructure = array(
    'google_keep' => 'Google Keep',
    'apple_notes' => 'Apple Notes',
    'google_tasks' => 'Google Tasks',
    'attachments' => 'Attachments',
    'archive' => 'Archive'
);
```

### Tag Processing

Tags are automatically extracted from:
- Google Keep labels
- Apple Notes hashtags (#tag)
- Custom metadata

## 🐛 Troubleshooting

### "Source not found or not readable"
- Verify the path to your export directory
- Check file permissions
- Ensure the export data is extracted (not zipped)

### "Invalid JSON in file"
- Check that the export from Google Takeout completed successfully
- Try re-exporting the data
- Verify the JSON files are not corrupted

### Missing notes
- Some notes may be skipped if they're empty or malformed
- Check the console output for error messages
- Review the error log for details

### PHP version issues
- Ensure you're running PHP 5.2.0 or higher
- Check: `php --version`
- Some features require PHP 5.3+ for proper JSON handling

## 📊 Import Statistics

After import completes, you'll see statistics like:

```
=== Import Statistics ===
Total items imported: 1,247
  - Google Keep: 523
  - Apple Notes: 389
  - Google Tasks: 335

Obsidian vault location: ./my-obsidian-vault
```

## 🔐 Privacy & Security

- All processing is done locally on your machine
- No data is sent to external servers
- Your notes remain private and under your control
- Export files can be deleted after import

## 🤝 Contributing

This analyzer is part of the Poche project. Feel free to:
- Report issues
- Submit improvements
- Add support for additional sources
- Improve documentation

## 📜 License

This project follows the Poche license: WTFPL 2.0

## 🎓 Tips for Obsidian Users

After importing your notes:

1. **Enable Tag Pane**: Settings → Core Plugins → Tag Pane
2. **Use Graph View**: Visualize connections between notes
3. **Search Everything**: Use Cmd/Ctrl + O for quick switcher
4. **Create Links**: Use [[Note Name]] to link between notes
5. **Install Plugins**:
   - Dataview for advanced queries
   - Calendar for date-based organization
   - Tasks for task management

## 📚 Additional Resources

- [Obsidian Documentation](https://help.obsidian.md/)
- [Markdown Guide](https://www.markdownguide.org/)
- [YAML Frontmatter](https://help.obsidian.md/Advanced+topics/YAML+front+matter)

## ❓ FAQ

**Q: Can I run the import multiple times?**
A: Yes, but duplicate files will be created with timestamps. Consider clearing the output directory first.

**Q: What happens to images and attachments?**
A: Image links are preserved. For Google Keep, attachment file paths are included. You may need to copy actual files manually.

**Q: Can I customize the markdown format?**
A: Yes, edit the `generateMarkdown()` method in `ObsidianExporter.class.php`.

**Q: Does this work on Windows?**
A: Yes, as long as PHP is installed and accessible from command line.

**Q: How do I keep my notes synchronized?**
A: This is a one-time import tool. For ongoing sync, consider Obsidian's native sync or third-party solutions.

---

**Happy note organizing! 📝✨**
