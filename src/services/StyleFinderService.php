<?php

declare(strict_types=1);

namespace thefacereport\faceshapestylefinder\services;

/**
 * Pure-PHP offline catalog loader, 81-path proportion classifier, and
 * self-contained widget renderer for Face Shape Style Finder.
 */
class StyleFinderService
{
    private static bool $assetsEmitted = false;

    /** @var array<string, mixed>|null */
    private static ?array $catalogCache = null;

    /**
     * Reset inline asset emission state (useful between independent render passes).
     */
    public static function resetAssetState(): void
    {
        self::$assetsEmitted = false;
    }

    /**
     * Load the complete bundled face-shape proportion and styling catalog.
     *
     * @return array<string, mixed>
     */
    public function getCatalog(): array
    {
        if (self::$catalogCache !== null) {
            return self::$catalogCache;
        }

        $path = dirname(__DIR__) . '/data/style-finder-data.json';
        if (!is_file($path) || !is_readable($path)) {
            self::$catalogCache = [];
            return self::$catalogCache;
        }

        $raw = file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        self::$catalogCache = is_array($decoded) ? $decoded : [];

        return self::$catalogCache;
    }

    /**
     * Return all 6 face shapes in canonical order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getShapes(): array
    {
        $catalog = $this->getCatalog();
        $order = $catalog['shapeOrder'] ?? [];
        $styles = $catalog['styles'] ?? [];
        $list = [];

        foreach ($order as $slug) {
            if (isset($styles[$slug]) && is_array($styles[$slug])) {
                $list[] = $styles[$slug];
            }
        }

        return $list;
    }

    /**
     * Return the 4 proportion questions and their 3 options each.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getQuestions(): array
    {
        $catalog = $this->getCatalog();
        $questions = $catalog['questions'] ?? [];

        return is_array($questions) ? $questions : [];
    }

    /**
     * Return the full eyewear, hairstyle, and beard style guide for a face shape slug.
     *
     * @return array<string, mixed>|null
     */
    public function getGuide(string $shape): ?array
    {
        $slug = strtolower(trim($shape));
        if ($slug === '') {
            return null;
        }

        $catalog = $this->getCatalog();
        $styles = $catalog['styles'] ?? [];

        if (!isset($styles[$slug]) || !is_array($styles[$slug])) {
            return null;
        }

        return $styles[$slug];
    }

    /**
     * Classify 4 proportion answer indices (each 0, 1, or 2) against all 81 lookup paths.
     *
     * @param array<int, int|string> $answers Four option indices in order:
     *                                        [face_length, forehead, jaw_width, jawline].
     *
     * @return array<string, mixed>|null
     */
    public function classify(array $answers): ?array
    {
        $values = array_values($answers);
        if (count($values) !== 4) {
            return null;
        }

        $key = '';
        foreach ($values as $value) {
            if (is_bool($value) || !is_numeric($value)) {
                return null;
            }
            $intVal = (int)$value;
            if ((string)$intVal !== trim((string)$value) || $intVal < 0 || $intVal > 2) {
                return null;
            }
            $key .= (string)$intVal;
        }

        $catalog = $this->getCatalog();
        $outcomes = $catalog['outcomes'] ?? [];
        $styles = $catalog['styles'] ?? [];

        if (!isset($outcomes[$key]) || !is_array($outcomes[$key]) || empty($outcomes[$key])) {
            return null;
        }

        $primary = (string)$outcomes[$key][0];
        $runnerUp = isset($outcomes[$key][1]) ? (string)$outcomes[$key][1] : null;
        $guide = $styles[$primary] ?? null;

        if (!is_array($guide)) {
            return null;
        }

        return [
            'key' => $key,
            'shape' => $primary,
            'label' => (string)($guide['label'] ?? ucfirst($primary)),
            'runnerUp' => $runnerUp,
            'runnerUpLabel' => ($runnerUp !== null && isset($styles[$runnerUp]['label']))
                ? (string)$styles[$runnerUp]['label']
                : null,
            'guide' => $guide,
            'runnerUpGuide' => ($runnerUp !== null && isset($styles[$runnerUp]))
                ? $styles[$runnerUp]
                : null,
        ];
    }

    /**
     * Render a self-contained, 100% offline Face Shape Style Finder widget HTML string.
     *
     * @param array{
     *     title?: string,
     *     theme?: string,
     *     mode?: string,
     *     shape?: string,
     *     showTitle?: bool
     * } $options
     */
    public function renderHtml(array $options = []): string
    {
        $catalog = $this->getCatalog();
        if (empty($catalog['styles'])) {
            return '';
        }

        $title = isset($options['title']) && is_string($options['title']) && trim($options['title']) !== ''
            ? trim($options['title'])
            : 'Face Shape Style Finder';

        $theme = isset($options['theme']) && strtolower((string)$options['theme']) === 'dark'
            ? 'dark'
            : 'light';

        $mode = isset($options['mode']) && strtolower((string)$options['mode']) === 'browse'
            ? 'browse'
            : 'quiz';

        $shape = isset($options['shape']) && is_string($options['shape'])
            ? strtolower(trim($options['shape']))
            : 'oval';
        if (!isset($catalog['styles'][$shape])) {
            $shape = 'oval';
        }

        $showTitle = !isset($options['showTitle']) || (bool)$options['showTitle'];

        $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $fallback = $catalog['styles'][$shape];
        $pills = '';
        foreach (($fallback['eyewear']['best'] ?? []) as $frame) {
            $pills .= '<span class="tfrsf-c-pill">' . $esc((string)$frame) . '</span>';
        }

        $fallbackHtml = sprintf(
            '<div class="tfrsf-c-fallback"><h4 class="tfrsf-c-heading">%s face shape</h4>'
            . '<p class="tfrsf-c-body">%s</p>'
            . '<div class="tfrsf-c-card"><h5 class="tfrsf-c-card-title">Eyewear frames to try</h5>'
            . '<div class="tfrsf-c-pills">%s</div><p class="tfrsf-c-body">%s</p></div></div>',
            $esc((string)($fallback['label'] ?? 'Oval')),
            $esc((string)($fallback['description'] ?? '')),
            $pills,
            $esc((string)($fallback['eyewear']['why'] ?? ''))
        );

        $headerHtml = $showTitle
            ? sprintf(
                '<header class="tfrsf-c-header"><h3 class="tfrsf-c-title">%s</h3>'
                . '<p class="tfrsf-c-intro">Answer four proportion questions or pick a face shape for eyewear, hairstyle, and beard guidance.</p></header>',
                $esc($title)
            )
            : '';

        $prefix = '';
        if (!self::$assetsEmitted) {
            self::$assetsEmitted = true;
            $catalogJson = json_encode(
                $catalog,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
            ) ?: '{}';
            $prefix = $this->inlineStyleAndScript($catalogJson);
        }

        return $prefix . sprintf(
            '<section class="tfrsf-c-widget tfrsf-c-%s" data-tfrsf-craft="1" data-mode="%s" data-shape="%s" aria-label="%s">'
            . '<div class="tfrsf-c-surface">%s<div class="tfrsf-c-app" data-tfrsf-c-app>%s</div></div></section>',
            $esc($theme),
            $esc($mode),
            $esc($shape),
            $esc($title),
            $headerHtml,
            $fallbackHtml
        );
    }

    private function inlineStyleAndScript(string $catalogJson): string
    {
        return '<script type="application/json" id="tfrsf-craft-catalog">' . $catalogJson . '</script>'
            . <<<'HTML'
<style>
.tfrsf-c-widget{--c-bg:#ffffff;--c-surface:#f5f4f0;--c-ink:#17171a;--c-body:#4b4b53;--c-muted:#5f5f69;--c-rule:#dcdad4;--c-accent:#9f1239;--c-tint:#fbf1f3;--c-spine:#9f1239;box-sizing:border-box;color:var(--c-ink);font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;font-size:15px;line-height:1.55;max-width:44rem;width:100%}
.tfrsf-c-widget *,.tfrsf-c-widget *::before,.tfrsf-c-widget *::after{box-sizing:border-box}
.tfrsf-c-dark{--c-bg:#141417;--c-surface:#1e1e23;--c-ink:#fafafa;--c-body:#d4d2cc;--c-muted:#a8a6a1;--c-rule:rgba(255,255,255,.14);--c-accent:#fb7185;--c-tint:rgba(159,18,57,.34);--c-spine:#e11d48}
.tfrsf-c-surface{background:var(--c-bg);color:var(--c-ink);border:1px solid var(--c-rule);border-top:3px solid var(--c-spine);border-radius:12px;padding:20px 22px}
.tfrsf-c-header{margin-bottom:14px}
.tfrsf-c-title,.tfrsf-c-heading{font-family:Georgia,"Times New Roman",serif;font-weight:600;line-height:1.2;margin:0;color:var(--c-ink)}
.tfrsf-c-title{font-size:1.38rem}
.tfrsf-c-heading{font-size:1.2rem;margin:.4rem 0 .55rem}
.tfrsf-c-intro{margin:.35rem 0 0;font-size:.9rem;color:var(--c-body)}
.tfrsf-c-app{border-top:1px solid var(--c-rule);padding-top:14px}
.tfrsf-c-bar{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}
.tfrsf-c-chip{appearance:none;background:var(--c-surface);color:var(--c-ink);border:1px solid var(--c-rule);border-radius:9999px;padding:6px 13px;font:inherit;font-size:.84rem;font-weight:500;cursor:pointer}
.tfrsf-c-chip[aria-selected="true"]{background:var(--c-tint);border-color:var(--c-accent);font-weight:600}
.tfrsf-c-meta{display:flex;justify-content:space-between;font-size:.8rem;color:var(--c-muted);margin-bottom:6px}
.tfrsf-c-track{width:100%;height:4px;background:var(--c-rule);border-radius:9999px;overflow:hidden;margin-bottom:12px}
.tfrsf-c-fill{height:100%;background:var(--c-accent)}
.tfrsf-c-options{display:grid;gap:8px}
.tfrsf-c-opt{appearance:none;width:100%;min-height:42px;padding:10px 14px;text-align:left;font:inherit;font-size:.92rem;color:var(--c-ink);background:var(--c-bg);border:1px solid var(--c-rule);border-radius:8px;cursor:pointer}
.tfrsf-c-opt:hover{background:var(--c-surface);border-color:var(--c-accent)}
.tfrsf-c-body{margin:.3rem 0 .6rem;color:var(--c-body);font-size:.92rem}
.tfrsf-c-muted{margin:0 0 .8rem;color:var(--c-muted);font-size:.84rem}
.tfrsf-c-tabs{display:flex;flex-wrap:wrap;gap:6px;border-bottom:1px solid var(--c-rule);padding-bottom:10px;margin:10px 0 12px}
.tfrsf-c-tab{appearance:none;background:transparent;color:var(--c-muted);border:1px solid transparent;border-radius:8px;padding:6px 12px;font:inherit;font-size:.84rem;font-weight:600;cursor:pointer}
.tfrsf-c-tab[aria-selected="true"]{background:var(--c-tint);border-color:var(--c-accent);color:var(--c-ink)}
.tfrsf-c-card{margin-top:10px;padding:14px 16px;background:var(--c-surface);border:1px solid var(--c-rule);border-radius:8px}
.tfrsf-c-card-title{margin:0 0 .45rem;font-size:.95rem;font-weight:600;color:var(--c-ink)}
.tfrsf-c-pills{display:flex;flex-wrap:wrap;gap:6px;margin:.3rem 0 .65rem}
.tfrsf-c-pill{display:inline-block;padding:4px 11px;font-size:.82rem;font-weight:500;border-radius:9999px;background:var(--c-bg);border:1px solid var(--c-rule);color:var(--c-ink)}
.tfrsf-c-list{margin:.4rem 0 .2rem;padding-left:1.15rem;color:var(--c-body)}
.tfrsf-c-list li{margin-bottom:.4rem;font-size:.9rem}
.tfrsf-c-list strong{color:var(--c-ink)}
.tfrsf-c-label{font-size:.76rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--c-accent);margin:.6rem 0 .3rem}
.tfrsf-c-actions{display:flex;flex-wrap:wrap;gap:10px 14px;margin-top:12px}
.tfrsf-c-btn{appearance:none;padding:7px 14px;border-radius:8px;border:1px solid var(--c-rule);background:var(--c-surface);color:var(--c-ink);font:inherit;font-size:.85rem;font-weight:600;cursor:pointer}
.tfrsf-c-link{appearance:none;padding:4px 0;border:0;background:transparent;color:var(--c-muted);font:inherit;font-size:.85rem;text-decoration:underline;cursor:pointer}
</style>
<script>
(function(){
  var dataEl=document.getElementById("tfrsf-craft-catalog");
  if(!dataEl)return;
  var cat=null;
  try{cat=JSON.parse(dataEl.textContent||"{}")}catch(e){return}
  if(!cat||!cat.styles||!Array.isArray(cat.questions))return;
  function mk(doc,tag,props){
    var n=doc.createElement(tag);
    if(props){for(var k in props){if(!Object.prototype.hasOwnProperty.call(props,k))continue;var v=props[k];if(v===undefined||v===null||v===false)continue;if(k.indexOf("on")===0&&typeof v==="function")n.addEventListener(k.slice(2),v);else if(k==="class")n.className=String(v);else n.setAttribute(k,v===true?"":String(v))}}
    for(var i=3;i<arguments.length;i++)add(doc,n,arguments[i]);
    return n;
  }
  function add(doc,p,c){if(c===undefined||c===null||c===false)return;if(Array.isArray(c)){for(var i=0;i<c.length;i++)add(doc,p,c[i]);return}p.appendChild(typeof c==="object"&&c.nodeType?c:doc.createTextNode(String(c)))}
  function mount(root){
    if(root.getAttribute("data-mounted")==="1")return;
    var app=root.querySelector("[data-tfrsf-c-app]");
    if(!app)return;
    root.setAttribute("data-mounted","1");
    var doc=root.ownerDocument;
    var st={mode:root.getAttribute("data-mode")==="browse"?"browse":"quiz",answers:[],shape:cat.styles[root.getAttribute("data-shape")]?root.getAttribute("data-shape"):"oval",tab:"eyewear",hair:"women"};
    function tabPanel(entry){
      if(st.tab==="eyewear"){var ew=entry.eyewear||{};return mk(doc,"div",{class:"tfrsf-c-card"},mk(doc,"h5",{class:"tfrsf-c-card-title"},"Eyewear frames to try"),mk(doc,"div",{class:"tfrsf-c-pills"},(ew.best||[]).map(function(f){return mk(doc,"span",{class:"tfrsf-c-pill"},f)})),mk(doc,"p",{class:"tfrsf-c-body"},ew.why||""))}
      if(st.tab==="hairstyles"){var hs=entry.hairstyles||{};var cuts=st.hair==="men"?(hs.men||[]):(hs.women||[]);return mk(doc,"div",{class:"tfrsf-c-card"},mk(doc,"h5",{class:"tfrsf-c-card-title"},"Hairstyles to try"),mk(doc,"p",{class:"tfrsf-c-body"},hs.principle||""),mk(doc,"div",{class:"tfrsf-c-bar"},mk(doc,"button",{type:"button",class:"tfrsf-c-chip","aria-selected":st.hair==="women"?"true":"false",onclick:function(){st.hair="women";draw()}},"Women's cuts"),mk(doc,"button",{type:"button",class:"tfrsf-c-chip","aria-selected":st.hair==="men"?"true":"false",onclick:function(){st.hair="men";draw()}},"Men's cuts")),mk(doc,"ul",{class:"tfrsf-c-list"},cuts.map(function(c){return mk(doc,"li",null,mk(doc,"strong",null,c.name+": "),c.why)})))}
      if(st.tab==="beard"){var bd=entry.beards||{};return mk(doc,"div",{class:"tfrsf-c-card"},mk(doc,"h5",{class:"tfrsf-c-card-title"},"Beard & grooming balance"),mk(doc,"p",{class:"tfrsf-c-body"},bd.goal||""),mk(doc,"ul",{class:"tfrsf-c-list"},(bd.best||[]).map(function(b){return mk(doc,"li",null,mk(doc,"strong",null,b.name+": "),b.why)})))}
      var ewa=(entry.eyewear&&entry.eyewear.avoid)||[],hsa=(entry.hairstyles&&entry.hairstyles.avoid)||[],bda=(entry.beards&&entry.beards.avoid)||"";
      return mk(doc,"div",{class:"tfrsf-c-card"},mk(doc,"h5",{class:"tfrsf-c-card-title"},"Styles that tend to work against this shape"),ewa.length?[mk(doc,"div",{class:"tfrsf-c-label"},"Eyewear"),mk(doc,"ul",{class:"tfrsf-c-list"},ewa.map(function(x){return mk(doc,"li",null,x)}))]:null,hsa.length?[mk(doc,"div",{class:"tfrsf-c-label"},"Hairstyles"),mk(doc,"ul",{class:"tfrsf-c-list"},hsa.map(function(x){return mk(doc,"li",null,x)}))]:null,bda?[mk(doc,"div",{class:"tfrsf-c-label"},"Beard"),mk(doc,"p",{class:"tfrsf-c-body"},bda)]:null);
    }
    function showGuide(slug,runnerUp,fromQuiz){
      var entry=cat.styles[slug];if(!entry)return;
      app.appendChild(mk(doc,"h4",{class:"tfrsf-c-heading"},entry.label+" face shape"));
      app.appendChild(mk(doc,"p",{class:"tfrsf-c-body"},entry.description));
      app.appendChild(mk(doc,"p",{class:"tfrsf-c-muted"},fromQuiz?(runnerUp&&cat.styles[runnerUp]?"Also close to the "+cat.styles[runnerUp].label+" profile.":"Closest match for your four proportion answers."):"Proportion guide for "+entry.label.toLowerCase()+" faces."));
      app.appendChild(mk(doc,"div",{class:"tfrsf-c-tabs",role:"tablist"},[["eyewear","Eyewear"],["hairstyles","Hairstyles"],["beard","Beard"],["avoid","Avoid"]].map(function(t){return mk(doc,"button",{type:"button",role:"tab",class:"tfrsf-c-tab","aria-selected":st.tab===t[0]?"true":"false",onclick:function(){st.tab=t[0];draw()}},t[1])})));
      app.appendChild(tabPanel(entry));
      if(fromQuiz){app.appendChild(mk(doc,"div",{class:"tfrsf-c-actions"},mk(doc,"button",{type:"button",class:"tfrsf-c-btn",onclick:function(){st.answers=[];draw()}},"Start again"),mk(doc,"button",{type:"button",class:"tfrsf-c-link",onclick:function(){st.answers.pop();draw()}},"Change last answer")))}
    }
    function draw(){
      app.innerHTML="";
      app.appendChild(mk(doc,"div",{class:"tfrsf-c-bar",role:"tablist"},mk(doc,"button",{type:"button",role:"tab",class:"tfrsf-c-chip","aria-selected":st.mode==="quiz"?"true":"false",onclick:function(){st.mode="quiz";draw()}},"4-Question Finder"),mk(doc,"button",{type:"button",role:"tab",class:"tfrsf-c-chip","aria-selected":st.mode==="browse"?"true":"false",onclick:function(){st.mode="browse";draw()}},"Browse 6 Shapes")));
      if(st.mode==="browse"){
        app.appendChild(mk(doc,"div",{class:"tfrsf-c-bar",role:"tablist"},cat.shapeOrder.map(function(s){return mk(doc,"button",{type:"button",role:"tab",class:"tfrsf-c-chip","aria-selected":st.shape===s?"true":"false",onclick:function(){st.shape=s;draw()}},cat.styles[s].label)})));
        showGuide(st.shape,null,false);
      }else if(st.answers.length===cat.questions.length){
        var m=cat.outcomes[st.answers.join("")];
        if(m&&m.length){st.shape=m[0];showGuide(m[0],m[1]||null,true)}
      }else{
        var q=cat.questions[st.answers.length],pct=Math.round(((st.answers.length+1)/cat.questions.length)*100);
        app.appendChild(mk(doc,"div",{class:"tfrsf-c-meta"},mk(doc,"span",null,"Question "+(st.answers.length+1)+" of "+cat.questions.length),mk(doc,"span",null,"100% offline")));
        app.appendChild(mk(doc,"div",{class:"tfrsf-c-track"},mk(doc,"div",{class:"tfrsf-c-fill",style:"width:"+pct+"%"})));
        app.appendChild(mk(doc,"h4",{class:"tfrsf-c-heading"},q.title));
        app.appendChild(mk(doc,"div",{class:"tfrsf-c-options"},q.options.map(function(opt,idx){return mk(doc,"button",{type:"button",class:"tfrsf-c-opt",onclick:function(){st.answers.push(idx);draw()}},opt)})));
        if(st.answers.length>0){app.appendChild(mk(doc,"div",{class:"tfrsf-c-actions"},mk(doc,"button",{type:"button",class:"tfrsf-c-link",onclick:function(){st.answers.pop();draw()}},"Back")))}
      }
    }
    draw();
  }
  function boot(){var list=document.querySelectorAll("[data-tfrsf-craft]");for(var i=0;i<list.length;i++)mount(list[i])}
  if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",boot)}else{boot()}
})();
</script>
HTML;
    }
}
