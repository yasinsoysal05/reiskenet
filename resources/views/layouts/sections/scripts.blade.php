<script src="//ajax.googleapis.com/ajax/libs/jquery/1.11.0/jquery.min.js"></script>
<script src="{{ asset('js/admin.js') }}"></script>
<link rel="stylesheet" href="//code.jquery.com/ui/1.10.4/themes/smoothness/jquery-ui.css" />
<script src="//code.jquery.com/ui/1.10.4/jquery-ui.min.js"></script>
<script type="text/javascript" src="{{ asset('js/includes/jquery.mjs.nestedSortable.js') }}"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/timepicker/1.3.5/jquery.timepicker.min.js">
</script>
@livewireScripts
<script type="text/javascript">
    $("#table-sortable").sortable({
        update: function(event, ui) {
            $("#table-sortable").each(function(index) {
                var obj = [];
                var type = document.getElementById('type').value;
                var pagination = document.getElementById('order-pagination').value;
                $("#table-sortable tr").each(function(index) {
                    obj.push($(this).data('id'));
                });

                $.ajax({
                        url: '{{ route('order') }}',
                        type: 'POST',
                        data: {
                            obj: obj,
                            type: type,
                            pagination: pagination
                        }
                    })
                    .done(function(response) {
                        //console.log(response);
                    })
                    .fail(function(jqXhr) {
                        console.log(jqXhr);
                    });
            });
        }
    }).disableSelection();
</script>
<script type="text/javascript">
    $("#table-sortable-cat-post_category").sortable({
        update: function(event, ui) {
            $("#table-sortable-cat-post_category").each(function(index) {
                var obj = [];
                var type = document.getElementById('type').value;
                var pagination = document.getElementById('order-pagination').value;
                $("#table-sortable-cat-post_category tr").each(function(index) {
                    obj.push($(this).data('id'));
                });

                $.ajax({
                        url: '{{ route('order') }}',
                        type: 'POST',
                        data: {
                            obj: obj,
                            type: type,
                            pagination: pagination
                        }
                    })
                    .done(function(response) {
                        console.log(response);
                    })
                    .fail(function(jqXhr) {
                        console.log(jqXhr);
                    });
            });
        }
    }).disableSelection();
</script>
<script type="text/javascript">
    $("#table-sortable-cat-post_category").sortable({
        update: function(event, ui) {
            $("#table-sortable-cat-post_category").each(function(index) {
                var obj = [];
                var type = document.getElementById('type').value;
                var pagination = document.getElementById('order-pagination').value;
                $("#table-sortable-cat-post_category tr").each(function(index) {
                    obj.push($(this).data('id'));
                });

                $.ajax({
                        url: '{{ route('order') }}',
                        type: 'POST',
                        data: {
                            obj: obj,
                            type: type,
                            pagination: pagination
                        }
                    })
                    .done(function(response) {
                        //console.log(response);
                    })
                    .fail(function(jqXhr) {
                        console.log(jqXhr);
                    });
            });
        }
    }).disableSelection();
</script>
<script type="text/javascript">
    $("#table-sortable-cat-news_category").sortable({
        update: function(event, ui) {
            $("#table-sortable-cat-news").each(function(index) {
                var obj = [];
                var type = document.getElementById('type').value;
                var pagination = document.getElementById('order-pagination').value;
                $("#table-sortable-cat-news tr").each(function(index) {
                    obj.push($(this).data('id'));
                });

                $.ajax({
                        url: '{{ route('order') }}',
                        type: 'POST',
                        data: {
                            obj: obj,
                            type: type,
                            pagination: pagination
                        }
                    })
                    .done(function(response) {
                        //console.log(response);
                    })
                    .fail(function(jqXhr) {
                        console.log(jqXhr);
                    });
            });
        }
    }).disableSelection();
</script>
<script type="text/javascript">
    $("#table-sortable-cat-service_category").sortable({
        update: function(event, ui) {
            $("#table-sortable-cat-service").each(function(index) {
                var obj = [];
                var type = document.getElementById('type').value;
                var pagination = document.getElementById('order-pagination').value;
                $("#table-sortable-cat-service tr").each(function(index) {
                    obj.push($(this).data('id'));
                });

                $.ajax({
                        url: '{{ route('order') }}',
                        type: 'POST',
                        data: {
                            obj: obj,
                            type: type,
                            pagination: pagination
                        }
                    })
                    .done(function(response) {
                        //console.log(response);
                    })
                    .fail(function(jqXhr) {
                        console.log(jqXhr);
                    });
            });
        }
    }).disableSelection();
</script>
<script>
    $('ol.sortable').nestedSortable({
        disableNesting: 'no-nest',
        forcePlaceholderSize: true,
        handle: 'div',
        helper: 'clone',
        items: 'li',
        maxLevels: 3,
        opacity: .6,
        placeholder: 'placeholder',
        revert: 250,
        tabSize: 25,
        tolerance: 'pointer',
        toleranceElement: '> div',

        /* The magic tric: */
        connectWith: '.sortable'
    });
</script>



<!-- BEGIN: Vendor JS-->
<script src="//cdn.ckeditor.com/42.0.0/ckeditor5.js"></script>
<script src="{{ asset(mix('assets/vendor/libs/jquery/jquery.js')) }}"></script>
<script src="{{ asset(mix('assets/vendor/libs/popper/popper.js')) }}"></script>
<script src="{{ asset(mix('assets/vendor/js/bootstrap.js')) }}"></script>
<script src="{{ asset(mix('assets/vendor/libs/node-waves/node-waves.js')) }}"></script>
<script src="{{ asset(mix('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js')) }}"></script>
<script src="{{ asset(mix('assets/vendor/libs/hammer/hammer.js')) }}"></script>
<script src="{{ asset(mix('assets/vendor/libs/typeahead-js/typeahead.js')) }}"></script>
<script src="{{ asset(mix('assets/vendor/js/menu.js')) }}"></script>


<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.4.0/Chart.min.js"></script>
@yield('vendor-script')
<!-- END: Page Vendor JS-->
<script>
    const isChrome = /Chrome/.test(navigator.userAgent) && /Google Inc/.test(navigator.vendor);
    const isSafari = /Safari/.test(navigator.userAgent) && /Apple Computer/.test(navigator.vendor);

    const copy = document.querySelector("#copy");
    const clear = document.querySelector("#clear");
    const spellcheck = document.querySelector("#spellcheck");
    const textarea = document.querySelector("textarea[id='content']");
    const highlights = document.querySelector("#highlights");
    const length = document.querySelector("#length");
    const output = document.querySelector("output");
    const list = document.querySelector("#list");
    const template = document.querySelector("template");

    let hiddens = [];
    let duplicates = {};

    // Text analysis
    const count = (text, minLength) => {
        // https://mathiasbynens.be/notes/es-unicode-property-escapes#word
        const wordRegex = isChrome || isSafari ?
            new RegExp(
                `([\\p{Alphabetic}\\p{Mark}\\p{Decimal_Number}\\p{Connector_Punctuation}\\p{Join_Control}]+){${minLength},}`,
                'gu') :
            new RegExp(`(\\w+){${minLength},}`, 'g');
        let result;
        const words = {};
        while ((result = wordRegex.exec(text)) !== null) {
            const word = result[0].toLowerCase();
            if (!words[word]) {
                words[word] = [];
            }
            words[word].push(result.index);
            words[word].push(result.index + word.length);
        }
        return words;
    };

    // Array manipulation
    const duplicatePass = ([key, value]) => 2 < value.length;

    const occurrenceComparator = ([keyA, valueA], [keyB, valueB]) =>
        valueB.length - valueA.length;

    const numberComparator = (numberA, numberB) => numberA - numberB;

    const differ = (object, [key, value], index) => {
        object[key] = {
            action: object[key] ? "KEEP" : "ADD",
            word: key,
            occurrences: value,
            index
        };

        return object;
    };

    const cleaner = (object, [word, details]) => {
        if (details.action) {
            delete details.action;
            object[word] = details;
        }
        return object;
    };

    const flattener = (array, details) => [...array, ...details.occurrences];

    // DOM manipulation
    const update = (item, details) => {
        item.style.zIndex = details.occurrences.length / 2;
        item.style.top = `${0.6 + details.index * 3}rem`;
        item.querySelector(".count").textContent = details.occurrences.length / 2;
    };

    const add = (word, details) => {
        const node = document.importNode(template.content, true);
        list.appendChild(node);
        const item = list.lastElementChild;
        item.id = `word-${word}`;
        const hidden = item.querySelector(".hidden");
        hidden.name = word;
        hidden.checked = hiddens.includes(word);
        hidden.addEventListener("change", handleToggle);
        item.querySelector(".word").textContent = word;
        update(item, details);
    };

    const keep = (word, details) => {
        const item = document.querySelector(`#word-${word}`);
        update(item, details);
    };

    const markObsolete = word => {
        document.querySelector(`#word-${word}`).classList.add("obsolete");
    };

    const remove = item => item.remove();

    const removeObsolete = () => {
        document.querySelectorAll(".obsolete").forEach(remove);
    };

    const render = ([word, details]) => {
        if (details.action === "ADD") {
            add(word, details);
        } else if (details.action === "KEEP") {
            keep(word, details);
        } else {
            markObsolete(word);
        }
    };

    const getHue = word => {
        return (
            360 -
            360 / Object.keys(duplicates).length * duplicates[word.toLowerCase()].index);

    };

    const getHSL = word => {
        const hue = getHue(word);
        return `hsl(${hue + 20}, 100%, ${180 < hue && hue < 360 ? 80 : 50}%)`;
    };

    const colorize = word => {
        const color = getHSL(word);
        const count = document.querySelector(`#word-${word} .count`);
        const wordElement = document.querySelector(`#word-${word} .word`);
        count.style.borderColor = color;
        count.style.backgroundColor = color;
        wordElement.style.borderColor = color;
        wordElement.style.backgroundColor = color;
    };

    const highlight = (occurrence, index, occurrences) => {
        let node;
        if (index < occurrences.length - 1) {
            if (index % 2) {
                const word = textarea.value.substring(occurrence, occurrences[index + 1]);
                node = document.createElement("mark");
                node.textContent = word;
                if (!hiddens.includes(word.toLowerCase())) {
                    const color = getHSL(word);
                    node.style.background = color;
                    node.style.border = `0.2rem solid ${color}`;
                }
            } else {
                const text = textarea.value.substring(occurrence, occurrences[index + 1]);
                node = document.createTextNode(text);
            }
        } else {
            const text = textarea.value.substring(occurrence);
            node = document.createTextNode(text + "\r\n\r\n");
        }
        highlights.appendChild(node);
    };

    const handleChange = () => {
        // Count words
        const words = count(textarea.value, length.value);

        // Diff word stats with previous
        const diff = Object.entries(words).
        filter(duplicatePass).
        sort(occurrenceComparator).
        reduce(differ, duplicates);

        // Render items
        Object.entries(diff).forEach(render);

        // Clean obsolete from duplicates
        duplicates = Object.entries(diff).reduce(cleaner, {});

        // Adjust height of list
        list.style.height = `${1.2 + Object.keys(duplicates).length * 3}rem`;

        // Colorize items
        Object.keys(duplicates).forEach(colorize);

        // Flatten occurrences
        const occurrences = Object.values(duplicates).
        reduce(flattener, [0]).
        sort(numberComparator);

        // Highlight
        while (highlights.firstChild) {
            highlights.removeChild(highlights.firstChild);
        }
        occurrences.forEach(highlight);

        // Remove
        window.setTimeout(removeObsolete, 400);
    };

    const handleToggle = event => {
        const word = event.target.name;
        if (event.target.checked) {
            if (!hiddens.includes(word)) {
                hiddens.push(word);
            }
        } else {
            const index = hiddens.indexOf(word);
            if (0 <= index) {
                hiddens.splice(index, 1);
            }
        }
        handleChange();
    };

    if (copy) copy.addEventListener("click", () => {
        textarea.select();
        document.execCommand("copy");
    });

    if (clear) clear.addEventListener("click", () => {
        textarea.value = "";
        textarea.focus();
        handleChange();
    });

    if (spellcheck) spellcheck.addEventListener("change", event => {
        textarea.setAttribute("spellcheck", event.target.checked.toString());
        const {
            value
        } = textarea;
        textarea.value = value + " ";
        textarea.value = value;
    });

    if (textarea) textarea.addEventListener("scroll", event => {
        highlights.scrollTop = event.target.scrollTop;
    });

    if (textarea) textarea.addEventListener(
        "focus",
        () => {
            textarea.value = "";
            handleChange();
        }, {
            once: true
        });

    if (textarea) textarea.addEventListener("input", handleChange);
    if (length) length.addEventListener("input", handleChange);
    if (length) length.addEventListener("input", () => output.textContent = length.value);

    if (textarea) handleChange();
</script>

<!-- BEGIN: Theme JS-->
<script src="{{ asset(mix('assets/js/main.js')) }}"></script>

<!-- END: Theme JS-->
<!-- Pricing Modal JS-->
@stack('pricing-script')
<!-- END: Pricing Modal JS-->
<!-- BEGIN: Page JS-->
@yield('page-script')
<!-- END: Page JS-->





<script>
    (function() {
        function cleanNestedDivs(element) {
            while (element.firstElementChild && element.firstElementChild.tagName === 'DIV') {
                let innerDiv = element.firstElementChild;
                while (innerDiv.firstChild) {
                    element.appendChild(innerDiv.firstChild);
                }
                element.removeChild(innerDiv);
            }

            const dataTypesToRemove = ['container-content', 'component-text'];
            for (let child of element.children) {
                if (child.tagName === 'DIV' && dataTypesToRemove.includes(child.getAttribute('data-type'))) {
                    while (child.firstChild) {
                        element.insertBefore(child.firstChild, child);
                    }
                    element.removeChild(child);
                } else if (child.tagName === 'DIV') {
                    cleanNestedDivs(child);
                }
            }
        }

        function syncCkeditorContent() {
            if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.content) {
                CKEDITOR.instances.content.updateElement();
            }
        }

        function syncBlockBuilderEditors() {
            Object.keys(window || {}).forEach(function(key) {
                if (key.indexOf('syncBlockEditorContent') === 0 && typeof window[key] === 'function') {
                    window[key]();
                }
            });
        }

        function initCkeditor() {
            var contentElement = document.getElementById('content');
            if (!contentElement || typeof CKEDITOR === 'undefined') {
                return;
            }

            var contentHTML = document.createElement('div');
            contentHTML.innerHTML = contentElement.value || '';
            cleanNestedDivs(contentHTML);
            contentElement.value = contentHTML.innerHTML.trim();

            var options = {
                filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
                filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token={{ csrf_token() }}',
                filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
                filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token=',
                height: '350px',
                uiColor: '#F5F8FA',
                allowedContent: true,
                disallowedContent: 'script; *[on*]',
                extraAllowedContent: '*[data-*]; div(*)[id]; span(*)[class]; div[data-type]; span[data-type]'
            };

            if (CKEDITOR.instances.content) {
                CKEDITOR.instances.content.destroy(true);
            }
            CKEDITOR.replace('content', options);

            var form = contentElement.closest('form');
            if (form && !form.__ckeditorBound) {
                form.addEventListener('submit', function() {
                    syncCkeditorContent();
                    syncBlockBuilderEditors();
                });
                form.__ckeditorBound = true;
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            initCkeditor();
        });
    })();
</script>
