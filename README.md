# survos/slugline-bundle

Symfony UX Twig components that render annotated Fountain scripts ([survos/slugline](../../lib/slugline)) and their assets catalog. Every `img=`, `cite=`, speaker and portrait reference is resolved against the catalog. A media fragment on an IIIF page (`img=nit-1868-p3#xywh=percent:3.5,52.7,13,4.3`) becomes an IIIF `pct:` crop. A fragment on any other image is drawn as an outline.

```bash
composer require survos/slugline-bundle
```

| Component | Props | Renders |
| --- | --- | --- |
| `Slugline:Script` | `script` (Script, `.fountain` path or Fountain text), `catalog` (Catalog or path; default: the catalog beside the script), `notes`, `spoken`, `styles` | Title page, scenes with numbers, cues with extensions, stills and page crops beside the lines that place them, pull quotes, cited sources, `spoken=` variants, speaker portraits (`portrait=yes`), other direction as chips |
| `Slugline:Storyboard` | `script`, `catalog`, `notes` | One panel per picture (a paragraph with `shot=` or `img=`), numbered, with its framing, move and duration, the action, the dialogue spoken over it, cards and sound cues; a shot without a picture yet shows its paragraph in a dashed frame. Scenes keep their headings, synopses and DIRECTOR notes. Prints three panels across |
| `Slugline:Catalog` | `catalog` (Catalog or path), `styles` | Characters (portrait, Wikidata, voice with draft preset and final take), assets grouped by kind, sources |
| `Slugline:Project` | `dir`, optional `scripts`, `catalog`, `notes` | A contents list, every `*.fountain` in the directory, then the shared catalog once |

```twig
<twig:Slugline:Project dir="{{ project_dir }}/data/scripts/desmoines" />
<twig:Slugline:Script :script="path" :notes="false" />
<twig:Slugline:Catalog catalog="{{ project_dir }}/data/scripts/desmoines/desmoines.assets.yaml" />
```

Unresolved references are shown, marked `missing`, never dropped. Each line has `id="line-<id>"` and each scene `id="scene-<number>"`, so links can point into a script.

A catalog `source` that is a URL or a site path (`/media/…`) is shown as an image. Any other source (`harvest:…`) is a pointer and is shown as text. A catalog read from MovieLabs OMC (`Survos\Slugline\Omc\OmcCatalog`) works the same way: pass it as `catalog`.

The styles are a small inline stylesheet scoped to `.slugline-*` classes. When several components share a page, pass `:styles="false"` to all but the first, or turn them off everywhere and style the classes yourself. `Survos\SluglineBundle\View\Presenter` builds the plain arrays the templates use. It has no Symfony dependency, so other renderers can use it too.

## Lantern commands

Lantern is slugline's strict-XML story format (`.lantern.xml`; see [the format](../../lib/slugline/docs/lantern-format.md)). The bundle adds console commands for it:

| Command | Does |
| --- | --- |
| `lantern:convert <file.fountain> [out] [--assets=] [--report]` | Converts annotated Fountain to Lantern; lists what Lantern has no place for |
| `lantern:format <files>… [--check]` | Rewrites files in the saved layout; `--check` changes nothing and fails if a file would change |
| `lantern:check <files>… [--catalog=omc-dir] [--site=index.xml]` | Schema, layout and (with a catalog) every relation, with line numbers |
| `lantern:schema [out]` | The RelaxNG grammar, generated from the classes |
| `lantern:catalog <omc-dir> <id> <title> [out]` | The Lantern catalog view of an OMC catalog |
