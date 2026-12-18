(function () {
    'use strict';

    function clone(val) {
        return JSON.parse(JSON.stringify(val));
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/[&<>"']/g, function (char) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[char];
            });
    }

    var htmlEditorsToInit = [];
    var htmlEditorsSync = [];

    function buildEditorSkeleton(id, height) {
        function div(cls, domId, style) {
            var el = document.createElement('div');
            if (cls) el.className = cls;
            if (domId) el.id = domId;
            if (style) el.setAttribute('style', style);
            return el;
        }

        var root = div('bx-html-editor', 'bx-html-editor-' + id, 'width: 100%; height: ' + height + 'px;');

        var toolbarCnt = div('bxhtmled-toolbar-cnt', 'bx-html-editor-tlbr-cnt-' + id);
        toolbarCnt.appendChild(div('bxhtmled-toolbar', 'bx-html-editor-tlbr-' + id));
        root.appendChild(toolbarCnt);

        root.appendChild(div('bxhtmled-search-cnt', 'bx-html-editor-search-cnt-' + id, 'display: none;'));

        var areaCnt = div('bxhtmled-area-cnt', 'bx-html-editor-area-cnt-' + id);
        areaCnt.appendChild(div('bxhtmled-iframe-cnt', 'bx-html-editor-iframe-cnt-' + id));
        var taCnt = div('bxhtmled-textarea-cnt', 'bx-html-editor-ta-cnt-' + id);
        areaCnt.appendChild(taCnt);
        areaCnt.appendChild(div('bxhtmled-resizer-overlay', 'bx-html-editor-res-over-' + id));
        areaCnt.appendChild(div('', 'bx-html-editor-split-resizer-' + id, 'display: none;'));
        root.appendChild(areaCnt);

        root.appendChild(div('bxhtmled-nav-cnt', 'bx-html-editor-nav-cnt-' + id, 'display: none;'));

        var taskbarCnt = div('bxhtmled-taskbar-cnt bxhtmled-taskbar-hidden', 'bx-html-editor-tskbr-cnt-' + id);
        taskbarCnt.appendChild(div('bxhtmled-taskbar-top-cnt', 'bx-html-editor-tskbr-top-cnt-' + id));
        root.appendChild(taskbarCnt);

        root.appendChild(div('', 'bx-html-editor-file-dialogs-' + id, 'display: none;'));

        return { root: root, taCnt: taCnt };
    }

    function buildEditorConfig(editorConfig) {
        var sample = null;

        if (window.BXHtmlEditor.editors) {
            for (var edId in window.BXHtmlEditor.editors) {
                if (window.BXHtmlEditor.editors.hasOwnProperty(edId)) {
                    var ed = window.BXHtmlEditor.editors[edId];
                    if (ed && ed.config && ed.Check && ed.Check()) {
                        sample = ed.config;
                        break;
                    }
                }
            }
        }

        if (!sample && window.BXHtmlEditor.configs) {
            var keys = Object.keys(window.BXHtmlEditor.configs);
            if (keys.length > 0) {
                sample = window.BXHtmlEditor.configs[keys[0]];
            }
        }

        var config;
        if (sample) {
            config = JSON.parse(JSON.stringify(sample));
        } else {
            config = {
                width: '100%',
                height: 240,
                allowPhp: false,
                bbCode: false,
                siteId: (window.BX && BX.message && BX.message('SITE_ID')) || 's1',
                lang: (window.BX && BX.message && BX.message('LANGUAGE_ID')) || 'ru',
                useFileDialogs: false,
                showComponents: false,
                askBeforeUnloadPage: false
            };
        }

        config.id = editorConfig.id;
        config.name = editorConfig.id;
        config.inputName = editorConfig.id;
        config.content = editorConfig.content;
        config.height = editorConfig.height;

        var width = 0;
        try {
            width = editorConfig.rootEl ? editorConfig.rootEl.offsetWidth : 0;
        } catch (e) {}
        config.width = width >= 200 ? width : '100%';

        config.showTaskbars = false;
        config.taskbarShown = false;
        config.autoResize = false;
        config.lazyLoad = false;
        config.askBeforeUnloadPage = false;
        config.setFocusAfterShow = false;

        return config;
    }

    function makeEditorResizable(editorConfig) {
        var grip = editorConfig.gripEl;
        var root = editorConfig.rootEl;
        if (!grip || !root) {
            return;
        }

        grip.addEventListener('mousedown', function (e) {
            e.preventDefault();
            var startY = e.clientY;
            var startHeight = root.offsetHeight;

            function onMove(ev) {
                var newHeight = Math.max(120, startHeight + (ev.clientY - startY));
                root.style.height = newHeight + 'px';
                var editor = window.BXHtmlEditor && window.BXHtmlEditor.Get(editorConfig.id);
                if (editor) {
                    editor.config.height = newHeight;
                    if (editor.ResizeSceleton) {
                        editor.ResizeSceleton(undefined, newHeight);
                    }
                }
            }

            function onUp() {
                document.removeEventListener('mousemove', onMove);
                document.removeEventListener('mouseup', onUp);
                document.body.style.cursor = '';
                document.body.style.userSelect = '';
            }

            document.body.style.cursor = 'ns-resize';
            document.body.style.userSelect = 'none';
            document.addEventListener('mousemove', onMove);
            document.addEventListener('mouseup', onUp);
        });
    }

    window.BvSnippetsIbBuilder = {
        mount: function (elementId, snippets, initialData, templates, sections, contentTemplates) {
            var root = document.getElementById(elementId);
            if (!root) return;

            templates = Array.isArray(templates) ? templates : [];
            sections = Array.isArray(sections) ? sections : [];
            contentTemplates = contentTemplates || {};

            var snippetMap = {};
            (snippets || []).forEach(function (s) {
                snippetMap[s.CODE] = s;
            });

            var blocks = clone(Array.isArray(initialData) ? initialData : []);

            blocks.forEach(function (block) {
                if (
                    block.template_code === undefined
                    && contentTemplates[block.snippet_code]
                    && contentTemplates[block.snippet_code].length > 0
                ) {
                    block.template_code = contentTemplates[block.snippet_code][0].CODE;
                }
            });

            var collapsedBlocks = typeof WeakSet === 'function' ? new WeakSet() : null;
            blocks.forEach(function (block) {
                if (collapsedBlocks) {
                    collapsedBlocks.add(block);
                }
            });
            var input = root.querySelector('.bv-snippets-builder__input');
            var listEl = root.querySelector('.bv-snippets-builder__list');
            var selectEl = root.querySelector('.bv-snippets-builder__snippet');
            var sectionEl = root.querySelector('.bv-snippets-builder__section');
            var searchEl = root.querySelector('.bv-snippets-builder__search');
            var addBtn = root.querySelector('.bv-snippets-builder__add');
            var counterEl = root.querySelector('.bv-snippets-builder__counter');

            if (sectionEl) {
                var allOption = document.createElement('option');
                allOption.value = '';
                allOption.textContent = 'Все разделы';
                sectionEl.appendChild(allOption);

                sections.forEach(function (section) {
                    var opt = document.createElement('option');
                    opt.value = String(section.ID);
                    opt.textContent = section.NAME;
                    sectionEl.appendChild(opt);
                });

                sectionEl.addEventListener('change', refreshSnippetOptions);
            }

            if (searchEl) {
                searchEl.addEventListener('input', refreshSnippetOptions);
            }

            var visibleSnippets = (snippets || []).length;

            function refreshSnippetOptions() {
                var sectionId = sectionEl ? sectionEl.value : '';
                var query = searchEl ? searchEl.value.trim().toLowerCase() : '';
                var selected = selectEl.value;
                var visible = 0;

                selectEl.innerHTML = '';

                (snippets || []).forEach(function (s) {
                    if (sectionId !== '' && String(s.SECTION_ID || '') !== sectionId) {
                        return;
                    }
                    if (query !== '' && ((s.NAME || '') + ' ' + (s.CODE || '')).toLowerCase().indexOf(query) === -1) {
                        return;
                    }

                    var opt = document.createElement('option');
                    opt.value = s.CODE;
                    opt.textContent = s.NAME + ' [' + s.CODE + ']';
                    selectEl.appendChild(opt);
                    visible += 1;
                });

                visibleSnippets = visible;

                if (visible === 0) {
                    var empty = document.createElement('option');
                    empty.value = '';
                    empty.textContent = 'Ничего не найдено';
                    selectEl.appendChild(empty);
                } else {

                    Array.prototype.forEach.call(selectEl.options, function (opt) {
                        if (opt.value === selected) {
                            selectEl.value = selected;
                        }
                    });
                }

                if (addBtn) {
                    addBtn.disabled = selectEl.value === '';
                }

                renderCounter();
            }

            refreshSnippetOptions();

            function updateInput() {
                input.value = JSON.stringify(blocks);
                renderCounter();
            }

            function renderCounter() {
                counterEl.textContent = 'Сниппетов: ' + visibleSnippets + ' · Блоков: ' + blocks.length;
            }

            var parentForm = root.closest('form');
            if (parentForm) {
                parentForm.addEventListener('submit', function () {

                    htmlEditorsSync.forEach(function (item) {
                        var ed = window.BXHtmlEditor && window.BXHtmlEditor.Get(item.id);
                        if (ed && typeof ed.GetContent === 'function' && (!ed.IsShown || ed.IsShown())) {
                            item.onUpdateCallback(ed.GetContent());
                        }
                    });
                    updateInput();
                });
            }

            function render() {
                listEl.innerHTML = '';
                htmlEditorsToInit = [];
                htmlEditorsSync = [];

                if (blocks.length === 0) {
                    listEl.innerHTML = '<div class="bv-snippets-empty">Нет добавленных блоков. Выберите сниппет и нажмите «Добавить блок».</div>';
                    updateInput();
                    return;
                }

                blocks.forEach(function (block, index) {
                    var snippet = snippetMap[block.snippet_code];
                    var blockEl = document.createElement('div');
                    blockEl.className = 'bv-snippets-block';
                    blockEl.draggable = true;

                    blockEl.style.setProperty('--bv-snippets-hue', String((index * 47 + 208) % 360));

                    var isCollapsed = collapsedBlocks && collapsedBlocks.has(block);
                    if (isCollapsed) {
                        blockEl.classList.add('bv-snippets-block--collapsed');
                    }

                    var isVisible = !block.hidden;
                    if (!isVisible) {
                        blockEl.classList.add('bv-snippets-block--hidden');
                    }

                    var header = document.createElement('div');
                    header.className = 'bv-snippets-block__header';
                    header.innerHTML =
                        '<span class="bv-snippets-grip">⋮⋮</span>' +
                        '<span class="bv-snippets-block__title">' + (snippet ? snippet.NAME : block.snippet_code) + ' <code>(' + block.snippet_code + ')</code></span>' +
                        '<div class="bv-snippets-block__actions">' +
                        '<label class="bv-snippets-block__visible" title="Показывать на сайте"><input type="checkbox" data-action="visible"' + (isVisible ? ' checked' : '') + '></label>' +
                        '<button type="button" data-action="collapse" title="Свернуть/развернуть">▾</button>' +
                        '<button type="button" data-action="up" title="Вверх">↑</button>' +
                        '<button type="button" data-action="down" title="Вниз">↓</button>' +
                        '<button type="button" data-action="duplicate" title="Дублировать">⧉</button>' +
                        '<button type="button" data-action="delete" title="Удалить">×</button>' +
                        '</div>';

                    var body = document.createElement('div');
                    body.className = 'bv-snippets-block__body';

                    var snippetContentTemplates = contentTemplates[block.snippet_code] || [];

                    if (snippetContentTemplates.length > 0) {

                        var currentTemplateCode = block.template_code;
                        if (!currentTemplateCode) {
                            if (snippet && snippet.TEMPLATE_CODE) {
                                currentTemplateCode = snippet.TEMPLATE_CODE;
                            } else {
                                currentTemplateCode = snippetContentTemplates[0].CODE;
                            }
                        }

                        var codeTemplateRow = document.createElement('div');
                        codeTemplateRow.className = 'bv-snippets-block__template';

                        var codeTemplateLabel = document.createElement('label');
                        codeTemplateLabel.innerHTML = '<span>Вёрстка:</span>';

                        var codeTemplateSelect = document.createElement('select');
                        codeTemplateSelect.className = 'adm-select';

                        var codeNoneOption = document.createElement('option');
                        codeNoneOption.value = 'none';
                        codeNoneOption.textContent = '— не выбрано (не выводить) —';
                        if (currentTemplateCode === 'none') {
                            codeNoneOption.selected = true;
                        }
                        codeTemplateSelect.appendChild(codeNoneOption);

                        var codeDefaultOption = document.createElement('option');
                        codeDefaultOption.value = 'default';
                        codeDefaultOption.textContent = 'Заглушка (по умолчанию)';
                        if (currentTemplateCode === 'default') {
                            codeDefaultOption.selected = true;
                        }
                        codeTemplateSelect.appendChild(codeDefaultOption);

                        snippetContentTemplates.forEach(function (t) {
                            var opt = document.createElement('option');
                            opt.value = t.CODE;
                            opt.textContent = t.NAME;
                            if (currentTemplateCode === t.CODE) {
                                opt.selected = true;
                            }
                            codeTemplateSelect.appendChild(opt);
                        });

                        codeTemplateSelect.addEventListener('change', function () {

                            block.template_code = this.value;
                            updateInput();
                        });

                        codeTemplateLabel.appendChild(codeTemplateSelect);
                        codeTemplateRow.appendChild(codeTemplateLabel);
                        body.appendChild(codeTemplateRow);
                    }

                    var blockTemplates = templates.filter(function (t) {
                        return t.SNIPPET_CODE === block.snippet_code;
                    });

                    if (blockTemplates.length > 0) {
                        var templateRow = document.createElement('div');
                        templateRow.className = 'bv-snippets-block__template';

                        var templateLabel = document.createElement('label');
                        templateLabel.innerHTML = '<span>Шаблон:</span>';

                        var templateSelect = document.createElement('select');
                        templateSelect.className = 'adm-select';

                        var emptyOption = document.createElement('option');
                        emptyOption.value = '';
                        emptyOption.textContent = '— не выбран —';
                        templateSelect.appendChild(emptyOption);

                        blockTemplates.forEach(function (t) {
                            var opt = document.createElement('option');
                            opt.value = String(t.ID);
                            opt.textContent = t.NAME;
                            templateSelect.appendChild(opt);
                        });

                        templateSelect.addEventListener('change', function () {
                            var template = blockTemplates.filter(function (t) {
                                return String(t.ID) === this.value;
                            }, this)[0];
                            if (!template) {
                                return;
                            }
                            block.data = clone(template.DATA || {});
                            updateInput();
                            render();
                        });

                        templateLabel.appendChild(templateSelect);
                        templateRow.appendChild(templateLabel);
                        body.appendChild(templateRow);
                    }

                    if (snippet && snippet.SCHEMA && snippet.SCHEMA.fields) {
                        block.data = block.data || {};
                        snippet.SCHEMA.fields.forEach(function (field) {
                            body.appendChild(renderField(field, block.data, function () {
                                updateInput();
                            }));
                        });
                    } else {
                        body.innerHTML = '<div class="bv-snippets-error">Сниппет не найден или не имеет схемы.</div>';
                    }

                    blockEl.appendChild(header);
                    blockEl.appendChild(body);
                    listEl.appendChild(blockEl);

                    var collapseBtn = header.querySelector('[data-action="collapse"]');
                    if (isCollapsed) {
                        collapseBtn.textContent = '▸';
                    }
                    collapseBtn.onclick = function () {
                        var collapsed = blockEl.classList.toggle('bv-snippets-block--collapsed');
                        this.textContent = collapsed ? '▸' : '▾';
                        if (collapsedBlocks) {
                            if (collapsed) {
                                collapsedBlocks.add(block);
                            } else {
                                collapsedBlocks.delete(block);
                            }
                        }
                    };

                    header.querySelector('[data-action="visible"]').onchange = function () {
                        if (this.checked) {
                            delete block.hidden;
                        } else {
                            block.hidden = true;
                        }
                        blockEl.classList.toggle('bv-snippets-block--hidden', !!block.hidden);
                        updateInput();
                    };

                    header.querySelector('[data-action="up"]').onclick = function () {
                        if (index > 0) {
                            var tmp = blocks[index];
                            blocks[index] = blocks[index - 1];
                            blocks[index - 1] = tmp;
                            render();
                        }
                    };

                    header.querySelector('[data-action="down"]').onclick = function () {
                        if (index < blocks.length - 1) {
                            var tmp = blocks[index];
                            blocks[index] = blocks[index + 1];
                            blocks[index + 1] = tmp;
                            render();
                        }
                    };

                    header.querySelector('[data-action="duplicate"]').onclick = function () {
                        var copy = clone(blocks[index]);
                        blocks.splice(index + 1, 0, copy);
                        render();
                    };

                    header.querySelector('[data-action="delete"]').onclick = function () {
                        if (confirm('Удалить блок?')) {
                            blocks.splice(index, 1);
                            render();
                        }
                    };

                    blockEl.addEventListener('dragstart', function (e) {
                        e.dataTransfer.setData('text/plain', String(index));
                    });
                    blockEl.addEventListener('dragover', function (e) {
                        e.preventDefault();
                    });
                    blockEl.addEventListener('drop', function (e) {
                        e.preventDefault();
                        var from = parseInt(e.dataTransfer.getData('text/plain'), 10);
                        if (!isNaN(from) && from !== index) {
                            var moved = blocks.splice(from, 1)[0];
                            blocks.splice(index, 0, moved);
                            render();
                        }
                    });
                });

                updateInput();

                BX.ready(function(){
                    setTimeout(function(){
                        if (window.BXHtmlEditor) {
                            htmlEditorsToInit.forEach(function(editorConfig) {
                                var config = buildEditorConfig(editorConfig);
                                window.BXHtmlEditor.Show(config);

                                var fallback = document.getElementById(editorConfig.id + '_fallback');
                                if (fallback) {
                                    fallback.style.display = 'none';
                                }

                                makeEditorResizable(editorConfig);

                                var attempts = 0;
                                (function bindEditor() {
                                    var editor = window.BXHtmlEditor.Get(editorConfig.id);
                                    if (editor) {

                                        ['OnIframeKeyup', 'OnIframeNewWord', 'OnIframeBlur', 'OnHtmlContentChangedByControl'].forEach(function (evt) {
                                            BX.addCustomEvent(editor, evt, function () {
                                                editorConfig.onUpdateCallback(editor.GetContent());
                                            });
                                        });

                                        htmlEditorsSync.push(editorConfig);

                                        setTimeout(function () {
                                            var ed = window.BXHtmlEditor.Get(editorConfig.id);
                                            if (ed && ed.ResizeSceleton) {
                                                ed.ResizeSceleton();
                                            }
                                        }, 400);
                                    } else if (++attempts < 25) {
                                        setTimeout(bindEditor, 200);
                                    } else {
                                        console.error('BV_SNIPPETS_IB_DEBUG: editor "' + editorConfig.id + '" was not initialized.');
                                    }
                                })();
                            });
                            htmlEditorsToInit = [];
                        } else {
                            console.error('BV_SNIPPETS_IB_DEBUG: BXHtmlEditor is not defined.');
                        }
                    }, 50);
                });
            }

            addBtn.onclick = function () {
                var code = selectEl.value;
                if (!code || !snippetMap[code]) return;
                var snippet = snippetMap[code];
                var newBlock = {
                    snippet_code: snippet.CODE,
                    data: {}
                };

                if (contentTemplates[code] && contentTemplates[code].length > 0) {
                    newBlock.template_code = 'default';
                }
                blocks.push(newBlock);
                render();
            };

            render();
        }
    };

    function renderField(fieldDef, dataObj, onChange) {
        var wrap = document.createElement('div');
        wrap.className = 'bv-snippets-field bv-snippets-field--' + fieldDef.type;

        var label = document.createElement('label');
        label.innerHTML = '<span>' + fieldDef.name + ' <small>(' + fieldDef.code + ')</small></span>';
        wrap.appendChild(label);

        dataObj[fieldDef.code] = dataObj[fieldDef.code] !== undefined ? dataObj[fieldDef.code] : (fieldDef.multiple ? [] : getDefaultValue(fieldDef.type));

        var inputContainer = document.createElement('div');
        inputContainer.className = 'bv-snippets-field__inputs';
        wrap.appendChild(inputContainer);

        function renderInputs() {
            inputContainer.innerHTML = '';
            if (fieldDef.multiple) {
                if (!Array.isArray(dataObj[fieldDef.code])) {
                    dataObj[fieldDef.code] = [];
                }
                dataObj[fieldDef.code].forEach(function (val, idx) {
                    var itemWrap = document.createElement('div');
                    itemWrap.className = 'bv-snippets-field__item';
                    itemWrap.appendChild(createInputControl(fieldDef, val, function (newVal) {
                        dataObj[fieldDef.code][idx] = newVal;
                        onChange();
                    }));

                    var delBtn = document.createElement('button');
                    delBtn.type = 'button';
                    delBtn.className = 'adm-btn';
                    delBtn.textContent = '×';
                    delBtn.onclick = function () {
                        dataObj[fieldDef.code].splice(idx, 1);
                        renderInputs();
                        onChange();
                    };
                    itemWrap.appendChild(delBtn);
                    inputContainer.appendChild(itemWrap);
                });

                var addBtn = document.createElement('button');
                addBtn.type = 'button';
                addBtn.className = 'adm-btn';
                addBtn.textContent = '+ Добавить элемент';
                addBtn.onclick = function () {
                    dataObj[fieldDef.code].push(getDefaultValue(fieldDef.type));
                    renderInputs();
                    onChange();
                };
                inputContainer.appendChild(addBtn);
            } else {
                inputContainer.appendChild(createInputControl(fieldDef, dataObj[fieldDef.code], function (newVal) {
                    dataObj[fieldDef.code] = newVal;
                    onChange();
                }));
            }
        }

        renderInputs();
        return wrap;
    }

    function getDefaultValue(type) {
        switch (type) {
            case 'bool':
                return '0';
            case 'list':
                return '';
            case 'group':
                return {};
            default:
                return '';
        }
    }

    function createInputControl(fieldDef, value, onUpdate) {
        var type = fieldDef.type;
        var settings = fieldDef.settings || {};

        if (type === 'string' || type === 'date' || type === 'time') {
            var input = document.createElement('input');
            input.type = type === 'date' ? 'date' : (type === 'time' ? 'time' : 'text');
            input.value = value || '';
            input.className = 'adm-input';
            input.oninput = function (e) {
                onUpdate(e.target.value);
            };
            return input;
        }

        if (type === 'text') {
            var textarea = document.createElement('textarea');
            textarea.rows = settings.rows || 4;
            textarea.value = value || '';
            textarea.className = 'adm-textarea';
            textarea.oninput = function (e) {
                onUpdate(e.target.value);
            };
            return textarea;
        }

        if (type === 'html') {
            var height = parseInt(settings.height, 10) || 240;
            var editorId = 'bv_snippets_html_' + Math.random().toString(36).substr(2, 9);

            var skeleton = buildEditorSkeleton(editorId, height);

            var textarea = document.createElement('textarea');
            textarea.id = editorId + '_fallback';
            textarea.value = value || '';
            textarea.style.width = '100%';
            textarea.style.height = height + 'px';
            textarea.oninput = function (e) {
                onUpdate(e.target.value);
            };
            skeleton.taCnt.appendChild(textarea);

            var editorContainer = document.createElement('div');
            editorContainer.className = 'bv-snippets-html-editor';
            editorContainer.appendChild(skeleton.root);

            var grip = document.createElement('div');
            grip.className = 'bv-snippets-editor-resize';
            grip.title = 'Потяните, чтобы изменить высоту редактора';
            editorContainer.appendChild(grip);

            htmlEditorsToInit.push({
                id: editorId,
                content: value || '',
                height: height,
                rootEl: skeleton.root,
                gripEl: grip,
                onUpdateCallback: onUpdate
            });

            return editorContainer;
        }

        if (type === 'bool') {
            var cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.checked = (value === '1' || value === true || value === 1);
            cb.onchange = function (e) {
                onUpdate(e.target.checked ? '1' : '0');
            };
            return cb;
        }

        if (type === 'list') {
            var select = document.createElement('select');
            select.className = 'adm-select';
            var opt0 = document.createElement('option');
            opt0.value = '';
            opt0.textContent = '-- Выберите --';
            select.appendChild(opt0);

            if (settings.options && Array.isArray(settings.options)) {
                settings.options.forEach(function (opt) {
                    var o = document.createElement('option');
                    o.value = opt.value;
                    o.textContent = opt.label;
                    if (value === opt.value) o.selected = true;
                    select.appendChild(o);
                });
            }

            select.onchange = function (e) {
                onUpdate(e.target.value);
            };
            return select;
        }

        if (type === 'file' || type === 'image') {
            var fileBox = document.createElement('div');
            fileBox.className = 'bv-snippets-file-input';
            fileBox.style.display = 'flex';
            fileBox.style.gap = '8px';
            fileBox.style.alignItems = 'center';
            fileBox.style.flexWrap = 'wrap';

            var fi = document.createElement('input');
            fi.type = 'text';
            fi.value = value || '';
            fi.className = 'adm-input';
            fi.placeholder = type === 'image' ? 'URL картинки' : 'URL файла';
            fi.style.flex = '1';
            fi.style.minWidth = '200px';

            var btnUpload = document.createElement('button');
            btnUpload.type = 'button';
            btnUpload.className = 'adm-btn';
            btnUpload.textContent = 'Загрузить с ПК';

            var btnServer = document.createElement('button');
            btnServer.type = 'button';
            btnServer.className = 'adm-btn';
            btnServer.textContent = 'Выбрать с сервера';

            var preview = document.createElement('div');
            preview.className = 'bv-snippets-file-preview';
            if (type === 'image' && value) {
                preview.innerHTML = '<img src="' + escapeHtml(value) + '" style="max-height:80px;margin-top:5px;display:block;border:1px solid #ccc;padding:2px;">';
            }

            fi.oninput = function (e) {
                onUpdate(e.target.value);
                if (type === 'image') {
                    if (e.target.value) {
                        preview.innerHTML = '<img src="' + escapeHtml(e.target.value) + '" style="max-height:80px;margin-top:5px;display:block;border:1px solid #ccc;padding:2px;">';
                    } else {
                        preview.innerHTML = '';
                    }
                }
            };

            btnUpload.onclick = function () {
                var fileInput = document.createElement('input');
                fileInput.type = 'file';
                if (type === 'image') {
                    fileInput.accept = 'image/*';
                }

                fileInput.onchange = function (e) {
                    var file = e.target.files[0];
                    if (!file) return;

                    var formData = new FormData();
                    formData.append('file', file);

                    btnUpload.textContent = 'Загрузка...';
                    btnUpload.disabled = true;

                    fetch('/local/modules/bv.snippets.ib/tools/upload.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        btnUpload.textContent = 'Загрузить с ПК';
                        btnUpload.disabled = false;
                        if (data.success && data.path) {
                            fi.value = data.path;
                            onUpdate(data.path);
                            if (type === 'image') {
                                preview.innerHTML = '<img src="' + escapeHtml(data.path) + '" style="max-height:80px;margin-top:5px;display:block;border:1px solid #ccc;padding:2px;">';
                            }
                        } else {
                            alert('Ошибка загрузки: ' + (data.error || 'Неизвестная ошибка'));
                        }
                    })
                    .catch(function (err) {
                        btnUpload.textContent = 'Загрузить с ПК';
                        btnUpload.disabled = false;
                        alert('Ошибка сети при загрузке файла');
                    });
                };

                fileInput.click();
            };

            btnServer.onclick = function () {
                if (window.BX && window.BX.FileDialog) {
                    window.BX.FileDialog.Open({
                        lang: BX.message('LANGUAGE_ID') || 'ru',
                        handler: function (filename, path, site) {
                            var fullPath = (path ? path + '/' : '') + filename;
                            if (fullPath.charAt(0) !== '/') {
                                fullPath = '/' + fullPath;
                            }
                            fi.value = fullPath;
                            onUpdate(fullPath);
                            if (type === 'image') {
                                preview.innerHTML = '<img src="' + escapeHtml(fullPath) + '" style="max-height:80px;margin-top:5px;display:block;border:1px solid #ccc;padding:2px;">';
                            }
                        }
                    });
                } else {
                    var p = prompt('Введите путь к файлу на сервере:', fi.value);
                    if (p !== null) {
                        fi.value = p;
                        onUpdate(p);
                        if (type === 'image') {
                            preview.innerHTML = '<img src="' + escapeHtml(p) + '" style="max-height:80px;margin-top:5px;display:block;border:1px solid #ccc;padding:2px;">';
                        }
                    }
                }
            };

            var container = document.createElement('div');
            container.style.width = '100%';
            fileBox.appendChild(fi);
            fileBox.appendChild(btnUpload);
            fileBox.appendChild(btnServer);
            container.appendChild(fileBox);
            if (type === 'image') {
                container.appendChild(preview);
            }
            return container;
        }

        if (type === 'group') {
            var groupWrap = document.createElement('div');
            groupWrap.className = 'bv-snippets-group-box';
            var subFields = settings.fields || [];
            value = value || {};

            subFields.forEach(function (subField) {
                groupWrap.appendChild(renderField(subField, value, function () {
                    onUpdate(value);
                }));
            });
            return groupWrap;
        }

        var fallback = document.createElement('input');
        fallback.type = 'text';
        fallback.value = value || '';
        fallback.oninput = function (e) {
            onUpdate(e.target.value);
        };
        return fallback;
    }
})();
