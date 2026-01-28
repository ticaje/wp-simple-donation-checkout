# 🌍 Translations / Traducciones

This directory contains translation files for the Simple Donation Checkout plugin.

## Available Languages

- 🇬🇧 **English** (default)
- 🇪🇸 **Español** (Spanish - Spain)

---

## File Structure

```
languages/
├── simple-donation-system.pot          # Template file (base for translations)
├── simple-donation-system-es_ES.po     # Spanish translation (editable)
├── simple-donation-system-es_ES.mo     # Spanish translation (compiled)
└── README.md                           # This file
```

---

## 📝 How to Edit Translations

### Option 1: Using Poedit (Recommended)

1. Download [Poedit](https://poedit.net/) (free)
2. Open the `.po` file (e.g., `simple-donation-system-es_ES.po`)
3. Edit translations
4. Save (Poedit auto-compiles to `.mo`)

### Option 2: Manual Editing

1. Open `.po` file in any text editor
2. Edit the `msgstr` lines:
   ```po
   msgid "Donate Now"
   msgstr "Donar Ahora"  ← Edit this line
   ```
3. Compile using the script:
   ```bash
   ./compile-translations.sh
   ```

---

## 🆕 Adding a New Language

### Step 1: Copy the template
```bash
cp simple-donation-system.pot simple-donation-system-fr_FR.po
```

### Step 2: Edit the header
Open the `.po` file and update:
```po
"Language: fr_FR\n"
"Language-Team: French\n"
```

### Step 3: Translate all strings
Edit each `msgstr` with the translated text.

### Step 4: Compile
```bash
./compile-translations.sh
```

---

## 🔧 WordPress Language Settings

To change the language in WordPress:

1. Go to **Settings** → **General**
2. Select **Site Language** (e.g., "Español")
3. Click **Save Changes**

WordPress will automatically load the correct translation file.

---

## 📦 Language File Format

### .pot (Template)
- Base file with all translatable strings
- Source for creating new translations
- Never edited directly

### .po (Portable Object)
- Human-readable translation file
- Can be edited with text editor or Poedit
- Contains original text (msgid) and translation (msgstr)

### .mo (Machine Object)
- Compiled binary version of .po
- Used by WordPress at runtime
- Generated from .po file

---

## 🚀 Quick Reference

### Compile all translations:
```bash
./compile-translations.sh
```

### Check available translations:
```bash
ls -l *.mo
```

### Test a translation:
1. Change WordPress language to the target language
2. Visit the donation page
3. All text should appear in the selected language

---

## 🆘 Troubleshooting

### Translation not showing?

1. **Clear cache**: Browser + WordPress cache
2. **Check language code**: Must match WordPress locale (e.g., `es_ES`, not `es`)
3. **Verify .mo file exists**: Run `ls -l *.mo`
4. **Re-compile**: Run `./compile-translations.sh`

### Text still in English?

Check if the string uses the translation function:
```php
// ✅ Translatable
__('Donate Now', 'simple-donation-system')

// ❌ Not translatable
echo "Donate Now";
```

---

## 📚 Resources

- [WordPress i18n Guide](https://developer.wordpress.org/plugins/internationalization/)
- [Poedit Documentation](https://poedit.net/support)
- [gettext Manual](https://www.gnu.org/software/gettext/manual/)

---

## 🤝 Contributing Translations

To contribute a new translation:

1. Create the `.po` file for your language
2. Translate all strings
3. Test thoroughly
4. Submit a pull request or contact the maintainer

---

**Plugin**: Simple Donation Checkout
**Text Domain**: `simple-donation-system`  
**Author**: Hb Lateral

