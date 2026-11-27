
(function($){
  var state = { page:1, per:20, s:'', stock:'', dirty:false };

  function confirmDiscard(next){
    if(!state.dirty){ next(); return; }
    if(confirm(SW_BEI.i18n.unsaved)){ state.dirty=false; next(); }
  }

  function fetch(page){
    $('#sw-bei-table').html('<p>'+escapeHtml(SW_BEI.i18n.loading)+'</p>');
    $.post(
      SW_BEI.ajax,
      { action:'sw_bei_fetch_products', nonce:SW_BEI.nonce, page:page||state.page, per:state.per, s:state.s, stock:state.stock },
      function(res){
        if(!res || !res.success){ $('#sw-bei-table').html('<p>'+escapeHtml(SW_BEI.i18n.error)+'</p>'); return; }
        render(res.data);
      }
    );
  }

  function rowInput(val, cls, type){
    type = type || 'text';
    var v = (val==null? '' : String(val).replace(/"/g,'&quot;'));
    return '<input class="sw-inp '+cls+'" type="'+type+'" value="'+v+'">';
  }
  function rowCheckbox(checked, cls){
    return '<input class="sw-chk '+cls+'" type="checkbox" '+(checked?'checked':'')+'>';
  }
  function escapeHtml(s){
    return (''+s).replace(/[&<>"']/g, function(m){
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m];
    });
  }

  function render(data){
    state.page = data.page; state.per = data.per;
    var showStock = (data.global_manage==1);
    var h = '';
    h += '<div class="sw-bei-grid '+(showStock?'has-stock':'no-stock')+'">';
    h += '<div class="sw-bei-row sw-bei-head">';
    h += '<div>'+escapeHtml(SW_BEI.i18n.product)+'</div>';
    h += '<div>'+escapeHtml(SW_BEI.i18n.attrs)+'</div>';
    h += '<div>'+escapeHtml(SW_BEI.i18n.sku)+'</div>';
    h += '<div>'+escapeHtml(SW_BEI.i18n.price)+'</div>';
    if(showStock){ h += '<div>'+escapeHtml(SW_BEI.i18n.manage)+'</div>'; h += '<div>'+escapeHtml(SW_BEI.i18n.stock)+'</div>'; }
    h += '</div>';

    function renderRow(obj, parentTitle, isVariation){
      var titleCell = isVariation
        ? '<div class="indent">'+escapeHtml(parentTitle)+'</div>'
        : '<div>'+rowInput(obj.title,'title')+'<div class="row-links"><a href="'+escapeHtml(obj.edit_link||'')+'" target="_blank" rel="noopener">'+escapeHtml(SW_BEI.i18n.edit)+'</a>｜<a href="'+escapeHtml(obj.view_link||'')+'" target="_blank" rel="noopener">'+escapeHtml(SW_BEI.i18n.preview)+'</a></div></div>';

      h += '<div class="sw-bei-row '+(isVariation?'is-variation':'')+'" data-id="'+parseInt(obj.id,10)+'" data-type="'+escapeHtml(isVariation?'variation':obj.type)+'">';
      h += titleCell;
      h += '<div class="attrs">'+escapeHtml(obj.attrs||'—')+'</div>';
      h += '<div>'+rowInput(obj.sku,'sku')+'</div>';
      h += '<div>'+rowInput(obj.regular_price,'price','number')+'</div>';
      if(showStock){
        h += '<div>'+rowCheckbox(!!obj.manage_stock,'manage')+'</div>';
        var dis = obj.manage_stock ? '' : 'disabled';
        var qtyVal = (obj.stock_qty==='' ? ' placeholder="-"' : ' value="'+escapeHtml(obj.stock_qty)+'"');
        h += '<div><input class="sw-inp qty" type="number" step="1"'+qtyVal+' '+dis+'></div>';
      }
      h += '</div>';
    }

    (data.groups||[]).forEach(function(g){
      renderRow(g.parent, null, false);
      (g.children||[]).forEach(function(v){ renderRow(v, g.parent.title, true); });
    });

    h += '</div>'; // grid

    h += '<div class="sw-bei-foot"><span>'+escapeHtml(SW_BEI.i18n.page_of.replace('%1$d', data.page).replace('%2$d', data.max))+'</span>';
    h += '<div class="sw-bei-pager">';
    h += '<button class="button sw-bei-prev" '+(data.page<=1?'disabled':'')+'>'+escapeHtml(SW_BEI.i18n.prev)+'</button>';
    h += '<button class="button sw-bei-next" '+(data.page>=data.max?'disabled':'')+'>'+escapeHtml(SW_BEI.i18n.next)+'</button>';
    h += '</div></div>';

    $('#sw-bei-table').html(h);
    // Remember the loaded values so that only changed fields are saved.
    $('#sw-bei-table .sw-bei-row[data-id]').each(function(){ $(this).data('orig', readRow($(this))); });

    $('#sw-bei-table input, #sw-bei-table select').on('change keyup', function(){ state.dirty = true; });
    $('#sw-bei-table .manage').on('change', function(){
      var row = $(this).closest('.sw-bei-row');
      var on = $(this).is(':checked');
      var qty = row.find('.qty');
      qty.prop('disabled', !on);
    });
    $('#sw-bei-table .sw-bei-prev').off('click').on('click', function(){ confirmDiscard(function(){ state.page=Math.max(1,state.page-1); fetch(state.page); }); });
    $('#sw-bei-table .sw-bei-next').off('click').on('click', function(){ confirmDiscard(function(){ state.page=state.page+1; fetch(state.page); }); });
  }

  function readRow($row){
    var type = $row.data('type');
    var obj = {};
    if(type!=='variation'){ obj.title = $row.find('.title').val(); }
    obj.sku = $row.find('.sku').val();
    obj.regular_price = $row.find('.price').val();
    var manage = $row.find('.manage');
    if(manage.length){ obj.manage_stock = manage.is(':checked') ? 1 : 0; }
    var qinp = $row.find('.qty');
    if(qinp.length){
      if(qinp.is(':disabled')){
        obj.stock_qty = '';
      } else {
        var qv = qinp.val();
        obj.stock_qty = (qv===''? '' : (parseInt(qv,10)||0));
      }
    }
    return obj;
  }

  // Collect changed rows, changed fields only.
  function gather(){
    var items = [];
    $('.sw-bei-row[data-id]').each(function(){
      var $row = $(this);
      var cur = readRow($row), orig = $row.data('orig') || {};
      var obj = { id: parseInt($row.attr('data-id'),10) }, changed = false;
      Object.keys(cur).forEach(function(k){
        if(String(cur[k]) !== String(orig[k])){ obj[k] = cur[k]; changed = true; }
      });
      if(changed){ items.push(obj); }
    });
    return items;
  }

  function save(){
    var items = gather();
    if(!items.length){ state.dirty=false; alert(SW_BEI.i18n.saved); return; }
    $.post(
      SW_BEI.ajax,
      { action:'sw_bei_save', nonce:SW_BEI.nonce, items:JSON.stringify(items) },
      function(res){
        if(res && res.success){
          var d = res.data || {};
          var errs = (d.results||[]).filter(function(r){ return !r.ok; });
          var skipped = parseInt(d.skipped, 10) || 0;
          var msg = errs.length
            ? SW_BEI.i18n.error + '\n' + errs.map(function(r){ return '#' + r.id + ': ' + r.message; }).join('\n')
            : SW_BEI.i18n.saved;
          if(skipped > 0){ msg += '\n' + SW_BEI.i18n.skipped.replace('%d', skipped); }
          alert(msg);
          if(skipped > 0){ return; } // keep the unsaved rows on screen so they can be saved again
          state.dirty=false;
          fetch(state.page);
        }else{
          alert(SW_BEI.i18n.error);
        }
      }
    ).fail(function(){ alert(SW_BEI.i18n.error); });
  }

  $(document).on('change', '#sw-bei-per', function(){
    var v = parseInt($(this).val(),10)||20;
    confirmDiscard(function(){ state.per=v; state.page=1; fetch(1); });
  });
  $(document).on('keydown', '#sw-bei-search', function(e){
    if(e.key==='Enter'){
      confirmDiscard(function(){ state.s=$('#sw-bei-search').val(); state.page=1; fetch(1); });
    }
  });
  $(document).on('change', '#sw-bei-stock', function(){
    confirmDiscard(function(){ state.stock=$('#sw-bei-stock').val(); state.page=1; fetch(1); });
  });

  $(document).on('click', '.sw-bei-save-top, .sw-bei-save-bottom', function(){ save(); });

  $(function(){ fetch(1); });
})(jQuery);
