import { EditorState } from '@codemirror/state';
import { EditorView, Decoration, ViewPlugin, WidgetType, keymap } from '@codemirror/view';
import { markdown } from '@codemirror/lang-markdown';
import { defaultKeymap, history, historyKeymap } from '@codemirror/commands';

class RuleWidget extends WidgetType {
  toDOM() {
    const node = document.createElement('span');
    node.className = 'cm-live-preview-rule';
    node.setAttribute('aria-hidden', 'true');
    return node;
  }
}

function decorationsFor(view) {
  const ranges = [];
  let inFence = false;
  for (let n = 1; n <= view.state.doc.lines; n += 1) {
    const line = view.state.doc.line(n);
    const value = line.text;
    const fence = /^\s*```/.test(value);
    if (fence) {
      ranges.push(Decoration.replace({}).range(line.from, line.to));
      ranges.push(Decoration.line({ class: 'cm-live-preview-fence' }).range(line.from));
      inFence = !inFence;
      continue;
    }
    if (inFence) {
      ranges.push(Decoration.line({ class: 'cm-live-preview-code-line' }).range(line.from));
      continue;
    }
    const heading = /^(#{1,6})\s+(.*)$/.exec(value);
    const quote = /^>\s?/.exec(value);
    const bullet = /^\s*[-*+]\s+/.exec(value);
    const ordered = /^\s*\d+[.)]\s+/.exec(value);
    if (/^\s*(?:---+|___+|\*\*\*+)\s*$/.test(value)) {
      ranges.push(Decoration.replace({ widget: new RuleWidget() }).range(line.from, line.to));
      continue;
    }
    if (heading) {
      const prefix = heading[1].length + 1;
      ranges.push(Decoration.replace({}).range(line.from, line.from + prefix));
      if (line.to > line.from + prefix) ranges.push(Decoration.mark({ class: 'cm-live-preview-heading cm-live-preview-h' + heading[1].length }).range(line.from + prefix, line.to));
    } else if (quote) {
      ranges.push(Decoration.replace({}).range(line.from, line.from + quote[0].length));
      ranges.push(Decoration.line({ class: 'cm-live-preview-quote' }).range(line.from));
    } else if (bullet || ordered) {
      const prefix = bullet || ordered;
      ranges.push(Decoration.replace({}).range(line.from, line.from + prefix[0].length));
      ranges.push(Decoration.line({ class: 'cm-live-preview-list' }).range(line.from));
    }
    const inline = /\*\*(.*?)\*\*|\*([^*\n]+?)\*|`(.*?)`/g;
    let match;
    while ((match = inline.exec(value)) !== null) {
      const token = match[0];
      const width = token.startsWith('**') ? 2 : 1;
      const from = line.from + match.index;
      ranges.push(Decoration.replace({}).range(from, from + width));
      ranges.push(Decoration.replace({}).range(from + token.length - width, from + token.length));
      if (token.length > width * 2) {
        const className = match[3] !== undefined ? 'cm-live-preview-inline-code'
          : match[2] !== undefined ? 'cm-live-preview-italic' : 'cm-live-preview-bold';
        ranges.push(Decoration.mark({ class: className }).range(from + width, from + token.length - width));
      }
    }
  }
  return Decoration.set(ranges, true);
}

const livePreview = ViewPlugin.fromClass(class {
  constructor(view) { this.decorations = decorationsFor(view); }
  update(update) {
    if (update.docChanged || update.selectionSet || update.viewportChanged) this.decorations = decorationsFor(update.view);
  }
}, { decorations: value => value.decorations });

function syncToolbar(view, toolbar) {
  if (!toolbar) return;
  const line = view.state.doc.lineAt(view.state.selection.main.head);
  const value = line.text;
  let inFence = false;
  const fenceMarker = String.fromCharCode(96).repeat(3);
  for (let n = 1; n <= line.number; n += 1) {
    if (view.state.doc.line(n).text.trimStart().startsWith(fenceMarker)) inFence = !inFence;
  }
  const states = {
    bold: /(^|[^*])\*\*.+?\*\*(?!\*)/.test(value),
    italic: /(^|[^*])\*[^*\n]+\*(?!\*)/.test(value),
    heading: /^\s*#{1,6}\s+/.test(value),
    bullet: /^\s*[-*+]\s+/.test(value),
    numbered: /^\s*\d+[.)]\s+/.test(value),
    quote: /^\s*>\s?/.test(value),
    inline_code: /\x60[^\x60\n]+\x60/.test(value),
    code_block: inFence,
    divider: /^\s*(?:---+|___+|\*\*\*+)\s*$/.test(value)
  };
  toolbar.querySelectorAll('[data-format]').forEach(button => {
    const active = Boolean(states[button.dataset.format]);
    button.classList.toggle('is-active', active);
    button.setAttribute('aria-pressed', active ? 'true' : 'false');
  });
}

function splitInlineAtCursor(value, offset) {
  const wrappers = ['**', '*', String.fromCharCode(96)];
  for (const marker of wrappers) {
    if (value.length <= marker.length * 2 || !value.startsWith(marker) || !value.endsWith(marker)) continue;
    if (offset <= marker.length || offset >= value.length - marker.length) continue;
    const inner = value.slice(marker.length, -marker.length);
    const innerOffset = Math.max(0, Math.min(inner.length, offset - marker.length));
    return {
      left: marker + inner.slice(0, innerOffset) + marker,
      right: inner.slice(innerOffset)
    };
  }
  return null;
}

function continueList(view) {
  const selection = view.state.selection.main;
  if (!selection.empty) return false;
  const line = view.state.doc.lineAt(selection.head);
  const list = /^(\s*)([-*+]|\d+[.)])\s+(.*)$/.exec(line.text);

  if (list) {
    if (!list[3].trim()) {
      view.dispatch({
        changes: { from: line.from, to: line.to, insert: '' },
        selection: { anchor: line.from },
        scrollIntoView: true
      });
      return true;
    }

    let marker = list[2];
    if (/^\d+[.)]$/.test(marker)) {
      marker = String(Number.parseInt(marker, 10) + 1) + marker.slice(-1);
    }
    const contentStart = line.text.length - list[3].length;
    const contentOffset = selection.head - line.from - contentStart;
    const split = splitInlineAtCursor(list[3], contentOffset);
    const nextPrefix = list[1] + marker + ' ';

    if (split) {
      const insert = line.text.slice(0, contentStart) + split.left + '\n' + nextPrefix + split.right;
      view.dispatch({
        changes: { from: line.from, to: line.to, insert },
        selection: { anchor: line.from + insert.indexOf('\n') + 1 + nextPrefix.length },
        scrollIntoView: true
      });
      return true;
    }

    const prefix = '\n' + nextPrefix;
    view.dispatch({
      changes: { from: selection.head, insert: prefix },
      selection: { anchor: selection.head + prefix.length },
      scrollIntoView: true
    });
    return true;
  }

  const blockPrefix = /^(\s*(?:#{1,6}\s+|>\s?))/.exec(line.text);
  const contentStart = blockPrefix ? blockPrefix[0].length : 0;
  const content = line.text.slice(contentStart);
  const offset = selection.head - line.from - contentStart;
  const split = splitInlineAtCursor(content, offset);
  if (!split) return false;

  const insert = line.text.slice(0, contentStart) + split.left + '\n' + split.right;
  view.dispatch({
    changes: { from: line.from, to: line.to, insert },
    selection: { anchor: line.from + insert.indexOf('\n') + 1 },
    scrollIntoView: true
  });
  return true;
}

function selectedLineRange(doc, selection) {
  const first = doc.lineAt(selection.from);
  const endPosition = selection.empty ? selection.to : Math.max(selection.from, selection.to - 1);
  const last = doc.lineAt(endPosition);
  return { first, last, block: doc.sliceString(first.from, last.to) };
}

function applyFormat(view, format) {
  const selection = view.state.selection.main;
  const doc = view.state.doc;

  if (format === 'bold' || format === 'italic' || format === 'inline_code') {
    const marker = format === 'bold' ? '**' : format === 'italic' ? '*' : String.fromCharCode(96);
    const from = selection.from;
    const to = selection.to;
    const selected = doc.sliceString(from, to);
    const wrapped = selected.length >= marker.length * 2
      && selected.startsWith(marker) && selected.endsWith(marker)
      && !(marker === '*' && selected.startsWith('**'));
    let insert;
    let anchor;
    let head;
    if (wrapped) {
      insert = selected.slice(marker.length, -marker.length);
      anchor = from;
      head = from + insert.length;
    } else if (selection.empty) {
      insert = marker + marker;
      anchor = from + marker.length;
      head = anchor;
    } else {
      insert = marker + selected + marker;
      anchor = from + marker.length;
      head = anchor + selected.length;
    }
    view.dispatch({
      changes: { from, to, insert },
      selection: { anchor, head },
      scrollIntoView: true,
      userEvent: 'input'
    });
    view.focus();
    return;
  }

  const range = selectedLineRange(doc, selection);
  const lines = range.block.split('\n');

  if (format === 'divider') {
    const currentLine = doc.lineAt(selection.head);
    const isDivider = /^\s*(?:---+|___+|\*\*\*+)\s*$/.test(currentLine.text);
    const insert = isDivider ? '' : '---';
    view.dispatch({
      changes: { from: currentLine.from, to: currentLine.to, insert },
      selection: { anchor: currentLine.from + insert.length },
      scrollIntoView: true,
      userEvent: 'input'
    });
    view.focus();
    return;
  }

  if (format === 'code_block') {
    const fence = String.fromCharCode(96).repeat(3);
    const fenced = lines.length >= 2 && lines[0].trimStart().startsWith(fence) && lines[lines.length - 1].trimStart().startsWith(fence);
    const body = fenced ? lines.slice(1, -1).join('\n') : range.block;
    const insert = fenced ? body : fence + '\n' + body + '\n' + fence;
    const cursor = fenced ? range.first.from : range.first.from + fence.length + 1 + body.length;
    view.dispatch({
      changes: { from: range.first.from, to: range.last.to, insert },
      selection: { anchor: cursor },
      scrollIntoView: true,
      userEvent: 'input'
    });
    view.focus();
    return;
  }

  const prefixes = { heading: '### ', bullet: '- ', numbered: '1. ', quote: '> ' };
  if (!Object.prototype.hasOwnProperty.call(prefixes, format)) return;
  const transformed = lines.map((value, index) => {
    if (format === 'heading') {
      const match = /^(\s*)#{1,6}\s+/.exec(value);
      if (match) return value.slice(match[0].length);
      const indent = /^\s*/.exec(value)[0];
      return indent + prefixes.heading + value.slice(indent.length);
    }
    if (format === 'quote') {
      const match = /^(\s*)>\s?/.exec(value);
      if (match) return value.slice(match[0].length);
      const indent = /^\s*/.exec(value)[0];
      return indent + prefixes.quote + value.slice(indent.length);
    }
    const match = /^(\s*)([-*+]|\d+[.)])\s+/.exec(value);
    const indent = match ? match[1] : /^\s*/.exec(value)[0];
    if (match && ((format === 'bullet' && /^[-*+]$/.test(match[2])) || (format === 'numbered' && /^\d+[.)]$/.test(match[2])))) {
      return value.slice(match[0].length);
    }
    const prefix = format === 'numbered' ? (index + 1) + '. ' : prefixes.bullet;
    return indent + prefix + value.slice(match ? match[0].length : indent.length);
  }).join('\n');

  view.dispatch({
    changes: { from: range.first.from, to: range.last.to, insert: transformed },
    selection: { anchor: range.first.from, head: range.first.from + transformed.length },
    scrollIntoView: true,
    userEvent: 'input'
  });
  view.focus();
}

function create({ textarea, host, onChange }) {
  let applyingExternalValue = false;
  const toolbar = textarea.closest('[data-text-mode]')?.querySelector('[data-details-toolbar]');
  const view = new EditorView({
    state: EditorState.create({
      doc: textarea.value || '',
      extensions: [
        history(),
        markdown(),
        keymap.of([{ key: 'Enter', run: continueList }, ...defaultKeymap, ...historyKeymap]),
        EditorView.perLineTextDirection.of(true),
        livePreview,
        EditorView.updateListener.of(update => {
          if (update.docChanged) {
            textarea.value = update.state.doc.toString();
            if (!applyingExternalValue && typeof onChange === 'function') onChange(textarea.value);
          }
          if (update.docChanged || update.selectionSet) syncToolbar(update.view, toolbar);
        }),
        EditorView.theme({
          '&': { direction: 'auto' },
          '.cm-content': { minHeight: '0', padding: '.85rem', fontFamily: 'inherit' },
          '.cm-scroller': { height: '100%', maxHeight: 'none', overflow: 'auto', fontFamily: 'inherit' },
          '.cm-line': { paddingInline: '.15rem' }
        })
      ]
    }),
    parent: host
  });
  syncToolbar(view, toolbar);
  if (toolbar) {
    toolbar.addEventListener('mousedown', event => {
      if (event.target.closest('button')) event.preventDefault();
    });
  }
  textarea.classList.add('is-code-editor-enhanced');
  return {
    setValue(value) {
      const next = String(value || '');
      if (view.state.doc.toString() !== next) {
        applyingExternalValue = true;
        try {
          view.dispatch({ changes: { from: 0, to: view.state.doc.length, insert: next } });
        } finally {
          applyingExternalValue = false;
        }
      }
      textarea.value = next;
    },
    focus() { view.focus(); },
    applyFormat(format) { applyFormat(view, format); }
  };
}

window.ZayanPostDetailsEditor = { create };
