/** @type {Map<string, Array<{ name: string, product_code: string, service_point_product: boolean, receiver_countries: string[] }>>} */
const CARRIER_PRODUCT_CACHE = new Map();

/** @type {Map<string, Array<{ code: string, name: string  }>>} */
const SERVICE_POINT_TYPE_CACHE = new Map();

const SHIPPING_TYPE_SELECTOR = 'select[name="woocommerce_shipmondo_shipping_product"]';

const SHIPPING_PRODUCT_SELECTOR = 'select[name="woocommerce_shipmondo_product_code"]';

const SERVICE_POINT_TYPE_MULTISELECT_SELECTOR = 'select[name="woocommerce_shipmondo_service_point_types[]"]';

/**
 * @param {string} selector
 */
function hideRow(selector) {
  const el = document.querySelector(selector);

  if (el) {
    const parent1 = el.parentElement;

    if (parent1) {
      const parent2 = parent1.parentElement;

      if (parent2) {
        const parent3 = parent2.parentElement;

        if (parent3) {
          const style = parent3.style;

          if (style) {
            style.display = 'none';
            style.setProperty('display', 'none');
          }
        }
      }
    }
  }
}

{
  const shippingTypeElement = document.querySelector(SHIPPING_TYPE_SELECTOR);

  if (shippingTypeElement) {
    const value = shippingTypeElement.value;

    if (value !== 'service_point') {
      hideRow(SHIPPING_PRODUCT_SELECTOR);
      hideRow(SERVICE_POINT_TYPE_MULTISELECT_SELECTOR);
    }
  }
}

/**
 * @return {string | null}
 */
function getInstanceId() {
  return new URLSearchParams(window.location.search).get('instance_id') || null;
}

/**
 * @param {string} productCode
 */
async function fetchServicePointTypes(productCode) {
  if (SERVICE_POINT_TYPE_CACHE.has(productCode)) {
    return;
  }

  const action = 'shipmondo_get_service_point_types';
  const nonce = jQuery('.service_point_types').data('nonce');

  const shippingMethodId = getInstanceId();

  /** @type {{ action: 'shipmondo_get_service_point_types'; nonce: string; product_code: string; instance_id: string }  | { action: 'shipmondo_get_service_point_types'; nonce: string; product_code: string }} */
  const input = shippingMethodId
    ? { action, nonce, product_code: productCode, instance_id: shippingMethodId }
    : { action, nonce, product_code: productCode };

  return fetch(ShipmondoAdminParams.ajax_url, {
    method: 'POST',
    body: new URLSearchParams(input),
    credentials: 'include',
  })
    .then(async (res) => {
      if (res.status >= 400) {
        throw new Error(`Received error status: ${res.status}`);
      }

      /** @type {Array<{ name: string; code: string }>} */
      const body = await res.json();

      SERVICE_POINT_TYPE_CACHE.set(productCode, body);
    })
    .catch((error) => {
      console.error(error);
    });
}

/**
 * @param {boolean} show
 * @return {void}
 */
function setShippingProductRowShown(show) {
  const element = jQuery(SHIPPING_PRODUCT_SELECTOR).parents().eq(2);

  if (show) {
    element.show();
  } else {
    element.hide();
  }
}

/**
 * @param {string| null| undefined} shippingType
 * @return {boolean}
 */
function isServicePointDelivery(shippingType) {
  return shippingType === 'pickup_point' || shippingType === 'service_point';
}

/**
 * @param {boolean} shown
 * @return {void}
 */
function switchServicePointTypeRowShown(shown) {
  const s = jQuery(SERVICE_POINT_TYPE_MULTISELECT_SELECTOR).parents().eq(2);

  if (shown) {
    s.show();
  } else {
    s.hide();
  }
}

jQuery(document).ready(function ($) {
  let shipping_agent = $('select[name="woocommerce_shipmondo_shipping_agent"]');
  let shipping_product = $(SHIPPING_TYPE_SELECTOR);

  const actualShippingProduct = $(SHIPPING_PRODUCT_SELECTOR);

  const servicePointTypeMultiselect = $(SERVICE_POINT_TYPE_MULTISELECT_SELECTOR);

  let shipping_product_options = [];

  shipping_product.find('option').each(function () {
    shipping_product_options[$(this).val()] = $(this).text();
  });

  let shipping_products_row = shipping_product.parents('tr');

  /**
   * @param {string} agent
   * @return {void}
   */
  function populateShippingAgentTypes(agent) {
    const products = {
      private: true,
      business: true,
      service_point: CARRIER_PRODUCT_CACHE.get(agent)?.some((p) => p?.service_point_product === true) === true,
    };

    const val = shipping_product.val();

    shipping_product.empty();

    $.each(products, function (key, entry) {
      let option = shipping_product_options[key];

      if (typeof option !== 'undefined' && entry == true) {
        shipping_product.append($('<option></option>').attr('value', key).text(option));

        if (key === val) {
          shipping_product.val(val);
        }
      }
    });

    shipping_products_row.show();
  }

  /**
   * @param {string | null} productCode
   * @return {void}
   */
  function renderServicePointTypeCheckboxes(productCode) {
    servicePointTypeMultiselect.hide();

    const SERVICE_POINT_TYPES_CHECKBOX_CONTAINER = 'SERVICE_POINT_TYPES_CHECKBOX_CONTAINER_SELECTOR';

    const currentContainer = jQuery(`#${SERVICE_POINT_TYPES_CHECKBOX_CONTAINER}`);

    if (typeof productCode !== 'string') {
      currentContainer.remove();
      servicePointTypeMultiselect.empty();
      switchServicePointTypeRowShown(false);
      return;
    }

    const servicePointTypes = SERVICE_POINT_TYPE_CACHE.get(productCode);

    if (!servicePointTypes) {
      return;
    }

    const selected = servicePointTypeMultiselect.val();

    servicePointTypeMultiselect.empty();

    for (const servicePointType of servicePointTypes) {
      const element = $('<option></option>').attr('value', servicePointType.code).text(servicePointType.name);

      const shouldCheck =
        (typeof selected === 'string' && selected === servicePointType.code) ||
        (Array.isArray(selected) && selected.includes(servicePointType.code));

      element.get(0).selected = shouldCheck;

      servicePointTypeMultiselect.append(element);
    }

    switchServicePointTypeRowShown(true);
  }

  /**
   * @return {Promise<void>}
   */
  async function updateServicePointTypeValues() {
    const currentShippingProduct = actualShippingProduct.val();
    const productCode = typeof currentShippingProduct === 'string' ? currentShippingProduct : null;

    if (productCode) {
      await fetchServicePointTypes(productCode).catch(() => {
        // NOTE: errors are handled by the function
      });
    }

    renderServicePointTypeCheckboxes(productCode);
  }

  /**
   * @param {string} shippingAgentId
   * @return {void}
   */
  function renderShippingProductOptions(shippingAgentId) {
    const selected = actualShippingProduct.val() || null;

    actualShippingProduct.empty();

    if (!shippingAgentId) {
      setShippingProductRowShown(false);
      return;
    }

    const shippingTypeValue = shipping_product.val();
    const servicePointDelivery =
      shippingTypeValue && typeof shippingTypeValue === 'string' ? isServicePointDelivery(shippingTypeValue) : false;

    // TODO: remove when adding support for selecting non-SP shipping products
    if (!servicePointDelivery) {
      setShippingProductRowShown(false);
      return;
    }

    const products = CARRIER_PRODUCT_CACHE.get(shippingAgentId);

    if (!products || !products.length) {
      setShippingProductRowShown(false);
      return;
    }

    const selectableShippingProducts = products.filter((p) => p.service_point_product === servicePointDelivery);

    // NOTE: should this be considered an error?
    if (!selectableShippingProducts) {
      setShippingProductRowShown(false);
      return;
    }

    setShippingProductRowShown(true);

    for (const product of selectableShippingProducts) {
      const element = $('<option></option>').attr('value', product.product_code).text(product.name);

      if (selected && product.product_code === selected) {
        element.attr('selected', 'true');
      }

      actualShippingProduct.append(element);
    }

    if (selected) {
      updateServicePointTypeValues();
    }
  }

  /**
   * @param {string} shippingAgentId
   * @return {Promise<void>}
   */
  async function fetchShippingProducts(shippingAgentId) {
    if (CARRIER_PRODUCT_CACHE.has(shippingAgentId)) {
      renderShippingProductOptions(shippingAgentId);
      updateServicePointTypeValues();
      return;
    }

    const action = 'shipmondo_get_shipping_products';
    const nonce = jQuery('.product_code').data('nonce');
    const shippingMethodId = getInstanceId();

    /** @type {{ action: 'shipmondo_get_shipping_products'; nonce: string; shipping_agent: string; instance_id: string } | { action: 'shipmondo_get_shipping_products'; nonce: string; shipping_agent: string }} */
    const input = shippingMethodId
      ? { action, nonce, shipping_agent: shippingAgentId, instance_id: shippingMethodId }
      : { action, nonce, shipping_agent: shippingAgentId };

    await fetch(ShipmondoAdminParams.ajax_url, {
      method: 'POST',
      body: new URLSearchParams(input),
      credentials: 'include',
    })
      .then(async (response) => {
        if (response.status >= 400) {
          throw new Error(`Received error status: ${response.status}`);
        }

        // TODO: handle parse errors
        /** @type {Array<{ name: string; product_code: string; service_point_product: boolean; receiver_countries: Array<string>; }>} */
        const responseBody = await response.json();

        if (responseBody && Array.isArray(responseBody) && responseBody.length) {
          CARRIER_PRODUCT_CACHE.set(shippingAgentId, responseBody);
        }
      })
      .catch((error) => {
        // TODO: actually handle errors
        console.error(error);
      });

    populateShippingAgentTypes(shippingAgentId);
    renderShippingProductOptions(shippingAgentId);
  }

  shipping_agent.on('change', function () {
    const currentShippingAgentValue = shipping_agent.val();
    fetchShippingProducts(currentShippingAgentValue).then(() => {
      populateShippingAgentTypes(currentShippingAgentValue);
      updateServicePointTypeValues();
    });
  });

  if (typeof shipping_agent !== 'undefined') {
    const currentShippingAgentValue = shipping_agent.val();
    fetchShippingProducts(currentShippingAgentValue).then(() => {
      populateShippingAgentTypes(currentShippingAgentValue);
      updateServicePointTypeValues();
    });
  }

  shipping_product.on('change', () => {
    renderShippingProductOptions(shipping_agent.val());
    updateServicePointTypeValues();
  });

  actualShippingProduct.on('change', () => {
    updateServicePointTypeValues();
  });
});

if (typeof ShipmondoAdminParams !== 'undefined') {
  var sWeightTranslation = ShipmondoAdminParams.sWeightTranslation;
  var sPriceTranslation = ShipmondoAdminParams.sPriceTranslation;
  var sQuantityTranslation = ShipmondoAdminParams.sQuantityTranslation;
  var sTitleTranslation = ShipmondoAdminParams.sTitleTranslation;
  var sMinimumTranslation = ShipmondoAdminParams.sMinimumTranslation;
  var sMaximumTranslation = ShipmondoAdminParams.sMaximumTranslation;
  var sShippingPriceTranslation = ShipmondoAdminParams.sShippingPriceTranslation;
  var sBtnAddNewPriceRangeRowTranslation = ShipmondoAdminParams.sBtnAddNewPriceRangeRowTranslation;
  var sCartTotalTranslation = ShipmondoAdminParams.sCartTotalTranslation;
  var sCurrencySymbol = ShipmondoAdminParams.sCurrencySymbol;
  var sWeightUnit = ShipmondoAdminParams.sWeightUnit;
  var sShippingRangeHelperTextTranslation = ShipmondoAdminParams.sShippingRangeHelperTextTranslation;

  jQuery(document).ready(function () {
    if (jQuery.urlParam('page') === 'wc-settings' && jQuery.urlParam('tab') === 'shipping') {
      addHtmlAfterTarget('.shipping_price', 'Weight', sWeightUnit);
      addHtmlAfterTarget('.shipping_price', 'Price', sCurrencySymbol);

      if (jQuery('.differentiated_price_type').val() === 'Weight') {
        jQuery('.shipping_price').parents().eq(2).hide();
        jQuery('.Price_tr').hide();
        jQuery('.Weight_tr').show();
      } else if (jQuery('.differentiated_price_type').val() === 'Price') {
        jQuery('.shipping_price').parents().eq(2).hide();
        jQuery('.Weight_tr').hide();
        jQuery('.Price_tr').show();
      }

      if (jQuery('.enable_free_shipping').val() === 'No') {
        jQuery('.free_shipping_total').parents().eq(2).hide();
      } else {
        jQuery('.free_shipping_total').parents().eq(2).show();
      }

      sRangeType = jQuery('.differentiated_price_type').val();
      var aShippingData = {
        action: 'shipmondo_get_price_ranges',
        iInstance_id: jQuery.urlParam('instance_id'),
        sRangeType: sRangeType,
        nonce: jQuery('.differentiated_price_type').data('nonce'),
      };
      jQuery.post(ShipmondoAdminParams.ajax_url, aShippingData, function (response) {
        if (response) {
          var returned = JSON.parse(response);

          if (returned.status === 'success') {
            if (returned.oData !== null && returned.oData !== 'undefined') {
              if (sRangeType === 'Price') {
                sUnit = sCurrencySymbol;
              } else if (sRangeType === 'Weight') {
                sUnit = sWeightUnit;
              }

              jQuery('.' + sRangeType + '_div > table > tbody > .shipmondo_tr').remove();

              for (oRow in returned.oData) {
                jQuery('.' + sRangeType + '_div > table > tbody').append(
                  RowToTablehtml(
                    returned.oData[oRow]['minimum'],
                    returned.oData[oRow]['maximum'],
                    returned.oData[oRow]['shipping_price'],
                    sUnit
                  )
                );
              }
            }
          }
        }
      });

      jQuery('.differentiated_price_type').on('change', function () {
        if (jQuery('.differentiated_price_type').val() === 'Quantity') {
          jQuery('.Weight_tr').hide();
          jQuery('.Price_tr').hide();
          jQuery('.shipping_price').parents().eq(2).show();
        } else if (jQuery('.differentiated_price_type').val() === 'Weight') {
          jQuery('.shipping_price').parents().eq(2).hide();
          jQuery('.Price_tr').hide();
          jQuery('.Weight_tr').show();
        } else if (jQuery('.differentiated_price_type').val() === 'Price') {
          jQuery('.shipping_price').parents().eq(2).hide();
          jQuery('.Weight_tr').hide();
          jQuery('.Price_tr').show();
        }
      });

      jQuery('.differentiated_price_type').on('change', function () {
        sRangeType = jQuery('.differentiated_price_type').val();
        var aShippingData = {
          action: 'shipmondo_get_price_ranges',
          iInstance_id: jQuery.urlParam('instance_id'),
          sRangeType: sRangeType,
          nonce: jQuery('.differentiated_price_type').data('nonce'),
        };

        jQuery.post(ShipmondoAdminParams.ajax_url, aShippingData, function (response) {
          if (response) {
            var returned = JSON.parse(response);

            if (returned.status === 'success') {
              if (returned.oData.oRows !== null && returned.oData.oRows !== 'undefined') {
                if (sRangeType === 'Price') {
                  sUnit = sCurrencySymbol;
                } else if (sRangeType === 'Weight') {
                  sUnit = sWeightUnit;
                }

                jQuery('.' + sRangeType + '_div > table > tbody > .shipmondo_tr').remove();

                for (oRow in returned.oData.oRows) {
                  jQuery('.' + sRangeType + '_div > table > tbody').append(
                    RowToTablehtml(
                      returned.oData.oRows[oRow]['minimum'],
                      returned.oData.oRows[oRow]['maximum'],
                      returned.oData.oRows[oRow]['shipping_price'],
                      sUnit
                    )
                  );
                }
              }
            } else if (returned.status === 'error') {
            }
          }
        });
      });

      jQuery('.button-add-new-price-range-row').on('click', function () {
        sRangeType = jQuery('.differentiated_price_type').val();

        if (sRangeType === 'Price') {
          sUnit = sCurrencySymbol;
        } else if (sRangeType === 'Weight') {
          sUnit = sWeightUnit;
        } else {
          sUnit = '';
        }

        jQuery(this).parent().siblings('.shipmondo_table').append(RowToTablehtml('', '', '', sUnit));
      });

      jQuery(document).on('click', '.button-delete-row', function () {
        if (jQuery(this).parent().parent().parent().children('.shipmondo_tr').length > 1) {
          jQuery(this).parents().eq(1).remove();
        }
      });

      jQuery(document).on('change', '.enable_free_shipping', function () {
        if (jQuery('.enable_free_shipping').val() === 'No') {
          jQuery('.free_shipping_total').parents().eq(2).hide();
        } else {
          jQuery('.free_shipping_total').parents().eq(2).show();
        }
      });

      jQuery(document).on(
        'change',
        '.shipmondo_input_shipping_price, .shipmondo_input_minimum, .shipmondo_input_maximum',
        function () {
          iMinimumPrice = jQuery(this).parent().parent().find('.shipmondo_input_minimum').val();
          iMaximumPrice = jQuery(this).parent().parent().find('.shipmondo_input_maximum').val();
          iShippingPrice = jQuery(this).parent().parent().find('.shipmondo_input_shipping_price').val();
          var bErrors = false;

          if (iShippingPrice) {
            if (!isNumeric(iShippingPrice) || parseInt(iShippingPrice) < 0) {
              jQuery(this).parent().parent().addClass('error-range-row');
              bErrors = true;
            }
          }

          if (iMaximumPrice && iMinimumPrice) {
            if (
              parseFloat(iMinimumPrice) >= parseFloat(iMaximumPrice) ||
              !isNumeric(iMinimumPrice) ||
              !isNumeric(iMaximumPrice)
            ) {
              jQuery(this).parent().parent().addClass('error-range-row');
              bErrors = true;
            }
          }

          if (!bErrors) {
            jQuery(this).parent().parent().removeClass('error-range-row');
          }
        }
      );

      jQuery('.woocommerce-save-button').on('click', function (event) {
        i = 1;
        shipmondo_price_rows = jQuery('.shipmondo_tr:visible');
        jQuery(
          '.shipmondo_input_maximum:visible, .shipmondo_input_minimum:visible, .shipmondo_input_shipping_price:visible'
        ).each(function () {
          if (!isNumeric(jQuery(this).val())) {
            jQuery(this).parent().parent().addClass('error-range-row');
          }

          if (jQuery(this).parent().parent().hasClass('error-range-row')) {
            event.preventDefault();
            return;
          }
        });

        oShippingRows = '{"oRows":[';
        jQuery(shipmondo_price_rows).each(function () {
          minimum_range = jQuery(this).find('.shipmondo_td_minimum > input').val();
          maximum_range = jQuery(this).find('.shipmondo_td_maximum > input').val();
          shipping_price_range = jQuery(this).find('.shipmondo_td_shipping_price > input').val();
          oShippingRows +=
            '{"minimum": "' +
            minimum_range +
            '", "maximum": "' +
            maximum_range +
            '", "shipping_price": "' +
            shipping_price_range +
            '"}';

          if (shipmondo_price_rows.length > i) {
            oShippingRows += ',';
          }

          i = i + 1;
        });

        oShippingRows += ']}';

        var data = {
          sRangeType: jQuery('.differentiated_price_type').val(),
          iInstance_id: jQuery.urlParam('instance_id'),
          oShippingRows: oShippingRows,
        };

        jQuery('.hidden_post_field').val(JSON.stringify(data));
      });
    }
  });

  jQuery.urlParam = function (name) {
    var results = new RegExp('[?&]' + name + '=([^&#]*)').exec(window.location.href);

    if (results == null) {
      return null;
    } else {
      return results[1] || 0;
    }
  };

  function isNumeric(n) {
    return !isNaN(parseFloat(n)) && isFinite(n);
  }

  function RowToTablehtml(minimum, maximum, shipping_price, symbol) {
    var inputType = symbol === 'kg' ? 'number' : 'text';

    var range_row_html =
      '<tr class="shipmondo_tr">' +
      '<td class="shipmondo_td_minimum">' +
      '<input class="shipmondo_input_minimum" type="' +
      inputType +
      '" placeholder="' +
      symbol +
      '" value="' +
      minimum +
      '"' +
      (inputType === 'number' ? ' step="0.01"' : '') +
      '>' +
      '</td>' +
      '<td class="shipmondo_unit_td_wrapper">' +
      '<div class="shipmondo_unit_wrapper">' +
      '<div class="shipmondo_minimum_sign_wrapper"><</div><div class="shipmondo_cart_total_wrapper">' +
      sCartTotalTranslation +
      '</div><div class="shipmondo_maximum_sign_wrapper"><=</div>' +
      '</div>' +
      '</td>' +
      '<td class="shipmondo_td_maximum">' +
      '<input class="shipmondo_input_maximum" type="' +
      inputType +
      '" placeholder="' +
      symbol +
      '" value="' +
      maximum +
      '"' +
      (inputType === 'number' ? ' step="0.01"' : '') +
      '>' +
      '</td>' +
      '<td class="shipmondo_td_shipping_price">' +
      '<input class="shipmondo_input_shipping_price" type="text" placeholder="' +
      sShippingPriceTranslation +
      '" value="' +
      shipping_price +
      '">' +
      '</td>' +
      '<td class="shipmondo_td_delete_row">' +
      '<input class="button-secondary button-delete-row" value="x" type="button">' +
      '</td>' +
      '</tr>';
    return range_row_html;
  }

  function addHtmlAfterTarget(target, html_class, symbol) {
    if (html_class === 'Price') {
      th_text = sPriceTranslation;
    } else {
      th_text = sWeightTranslation;
    }

    var tr_html =
      '<tr style="display: none;" class="' +
      html_class +
      '_tr" valign="top">' +
      '<th></th>' +
      '<td class="' +
      html_class +
      '_td">' +
      '<div class="' +
      html_class +
      '_div">' +
      '<table class="' +
      html_class +
      '_shipmondo_table shipmondo_table">' +
      '<tr>' +
      '<th>' +
      sMinimumTranslation +
      ' ' +
      th_text +
      ' (' +
      symbol +
      ')' +
      '</th>' +
      '<th>' +
      '</th>' +
      '<th>' +
      sMaximumTranslation +
      ' ' +
      th_text +
      ' (' +
      symbol +
      ')' +
      '</th>' +
      '<th>' +
      sShippingPriceTranslation +
      '</th>' +
      '</tr>' +
      RowToTablehtml('', '', '', symbol) +
      '</table>' +
      '<div class="save_and_addnew_wrapper">' +
      '<input class="shipmondo_range_type" type="hidden" value="' +
      html_class +
      '" ></input>' +
      '<input class="button-secondary button-add-new-price-range-row" value="' +
      sBtnAddNewPriceRangeRowTranslation +
      '" type="button">' +
      '</div>' +
      '</div>' +
      '</td>' +
      '</tr>';

    jQuery(tr_html).insertAfter(jQuery(target).parents().eq(2));

    jQuery('.' + html_class + '_td').prepend(
      '<div class="shipmondo_range_helper_text">' + sShippingRangeHelperTextTranslation + '</div>'
    );
  }
}
