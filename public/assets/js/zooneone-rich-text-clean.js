/**
 * window.ZooRichText: turns what is typed or pasted into the rich text box into
 * the few tags it supports: p, h3, ul, ol, li, br, strong, em, u.
 *
 * This keeps pastes from Word, Google Docs and web pages tidy. It is not the
 * security check: the server cleans the value again on save and on display.
 */
(function () {
    'use strict';

    if (window.ZooRichText) {
        return;
    }

    var SKIP = /^(SCRIPT|STYLE|TITLE|META|LINK|TEMPLATE|NOSCRIPT|IFRAME|OBJECT|SVG|MATH|TEXTAREA|SELECT|BUTTON|INPUT|VIDEO|AUDIO)$/;
    var BLOCK = /^(P|DIV|SECTION|ARTICLE|HEADER|FOOTER|MAIN|ASIDE|NAV|BLOCKQUOTE|PRE|TABLE|THEAD|TBODY|TFOOT|TR|DL|DT|DD|LI|FIGURE|FIGCAPTION|ADDRESS|FORM|HR)$/;
    var MARKS = ['strong', 'em', 'u'];

    function escape(text) {
        return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    /** Bold, italic and underline in force inside this element, from its tag or its style. */
    function marksOf(element, marks) {
        var tag = element.tagName.toUpperCase();
        var style = element.style || {};
        var weight = style.fontWeight || '';
        var next = {
            strong: marks.strong || tag === 'B' || tag === 'STRONG',
            em: marks.em || tag === 'I' || tag === 'EM',
            u: marks.u || tag === 'U' || tag === 'INS',
        };

        if (weight) {
            next.strong = /^bold/.test(weight) || parseInt(weight, 10) >= 600;
        }
        if (style.fontStyle) {
            next.em = style.fontStyle === 'italic';
        }
        if (tag !== 'A' && /underline/.test(style.textDecoration || style.textDecorationLine || '')) {
            next.u = true;
        }

        return next;
    }

    /** One line of text: neighbouring marks joined, no spaces or breaks at its ends. */
    function tidy(run) {
        var before;

        do {
            before = run;
            run = run.replace(/<\/(strong|em|u)><\1>/g, '');
        } while (run !== before);

        run = run.replace(/ {2,}/g, ' ').replace(/ ?<br> ?/g, '<br>').replace(/^(?: |<br>)+|(?: |<br>)+$/g, '');

        return run.replace(/<[^>]+>/g, '').trim() === '' ? '' : run;
    }

    function collector() {
        return { blocks: [], run: '', tag: 'p' };
    }

    function flush(out) {
        var html = tidy(out.run);

        if (html !== '') {
            out.blocks.push({ tag: out.tag, html: html });
        }

        out.run = '';
    }

    function addText(node, marks, out) {
        var text = escape(node.nodeValue.replace(/[\s\u00a0]+/g, ' '));

        out.run += text.trim() === '' ? text : MARKS.reduceRight(function (html, mark) {
            return marks[mark] ? '<' + mark + '>' + html + '</' + mark + '>' : html;
        }, text);
    }

    function walk(node, marks, out) {
        node.childNodes.forEach(function (child) {
            if (child.nodeType === 3) {
                addText(child, marks, out);

                return;
            }

            var tag = child.nodeType === 1 ? child.tagName.toUpperCase() : 'SCRIPT';

            if (SKIP.test(tag)) {
                return;
            }

            if (tag === 'BR') {
                out.run += '<br>';
            } else if (tag === 'UL' || tag === 'OL') {
                var points = list(child, marks);

                flush(out);

                if (points !== '') {
                    out.blocks.push({ tag: 'list', html: points });
                }
            } else if (/^H[1-6]$/.test(tag)) {
                var outer = out.tag;

                flush(out);
                out.tag = 'h3';
                walk(child, marksOf(child, marks), out);
                flush(out);
                out.tag = outer;
            } else if (BLOCK.test(tag)) {
                flush(out);
                walk(child, marksOf(child, marks), out);
                flush(out);
            } else {
                walk(child, marksOf(child, marks), out);
                out.run += tag === 'TD' || tag === 'TH' ? ' ' : '';
            }
        });
    }

    /** One list with its nested lists; the blocks inside a point become its lines. */
    function list(element, marks) {
        var items = [];
        var name = element.tagName.toLowerCase();

        Array.from(element.children).forEach(function (child) {
            var tag = child.tagName.toUpperCase();

            // Browsers and Word may put a nested list beside its point, not in it.
            if ((tag === 'UL' || tag === 'OL') && items.length) {
                items[items.length - 1] += list(child, marks);

                return;
            }

            var out = collector();

            walk({ childNodes: [child] }, marks, out);
            flush(out);

            var html = out.blocks.map(function (block, index) {
                var afterText = index > 0 && out.blocks[index - 1].tag !== 'list';

                return (block.tag !== 'list' && afterText ? '<br>' : '') + block.html;
            }).join('');

            if (html !== '') {
                items.push(html);
            }
        });

        return items.length ? '<' + name + '><li>' + items.join('</li><li>') + '</li></' + name + '>' : '';
    }

    function blocksOf(root) {
        var out = collector();

        walk(root, {}, out);
        flush(out);

        return out.blocks;
    }

    function join(blocks) {
        return blocks.map(function (block) {
            return block.tag === 'list' ? block.html : '<' + block.tag + '>' + block.html + '</' + block.tag + '>';
        }).join('');
    }

    /** Parsed in a document of its own, where nothing loads and no script runs. */
    function parse(html) {
        return new DOMParser().parseFromString(html, 'text/html').body;
    }

    function linesOf(text) {
        return text.split(/\r\n|\r|\n/).map(function (line) {
            return { tag: 'p', html: tidy(escape(line.replace(/[\s\u00a0]+/g, ' '))) };
        }).filter(function (block) {
            return block.html !== '';
        });
    }

    window.ZooRichText = {
        /** The clean HTML of an element's content. */
        fromElement: function (element) {
            return join(blocksOf(element));
        },

        /** The clean HTML of an HTML string. */
        fromHtml: function (html) {
            return join(blocksOf(parse(html)));
        },

        /** What to insert for a paste. A single line goes into the line being typed. */
        fromClipboard: function (data) {
            var html = data.getData('text/html');
            var blocks = html ? blocksOf(parse(html)) : linesOf(data.getData('text/plain'));

            return blocks.length === 1 && blocks[0].tag === 'p' ? blocks[0].html : join(blocks);
        },
    };
})();
