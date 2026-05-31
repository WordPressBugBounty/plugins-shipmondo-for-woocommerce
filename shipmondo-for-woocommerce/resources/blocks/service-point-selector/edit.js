import { registerBlockType } from '@wordpress/blocks';
import { __, _x, sprintf } from '@wordpress/i18n';
import metadata from './block.json';
import './style/style.scss';

registerBlockType(metadata, {
  edit: () => {
    return (
      <div className={'shipmondo_service_point_selection'}>
        <h3 className={'service_point_title'}>{__('Service Point', 'shipmondo-for-woocommerce')}</h3>
        <div className={'selected_service_point service_point'}>
          <>
            <div className={'header'}>
              <span className={'name'}>
                {_x('Service Point Name', 'Example for editor', 'shipmondo-for-woocommerce')}
              </span>

              <span className={'rate_name'}>
                {' - '}
                {_x('Shipping Method Name', 'Example for editor', 'shipmondo-for-woocommerce')}
              </span>
            </div>

            <div className={'location'}>
              <div className={'address_info'}>
                {sprintf(
                  // translators: %1$s: Address, %2$s: Zip Code, %3$s: City
                  __('%1$s, %2$s %3$s', 'shipmondo-for-woocommerce'),
                  _x('Streetname 1', 'Example for editor', 'shipmondo-for-woocommerce'),
                  '1234',
                  _x('Cityname', 'Example for editor', 'shipmondo-for-woocommerce')
                )}
              </div>

              <div className={'distance'}>
                {1.2} {__('km', 'shipmondo-for-woocommerce')}
              </div>
            </div>
          </>
        </div>

        <div className={'powered_by_shipmondo'}>
          <p>{__('Powered by Shipmondo', 'shipmondo-for-woocommerce')}</p>
        </div>
      </div>
    );
  },
});
