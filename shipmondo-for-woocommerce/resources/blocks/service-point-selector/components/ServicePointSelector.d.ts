type ServicePointSelectorInputArguments = {
  shippingPackage: {
    name: string;
    package_id: string | number;
    shipping_rates: Array<{
      name: string;
      selected: boolean;
      method_id: string;
      meta_data: Array<
        | { key: 'shipping_agent'; value: string }
        | { key: 'product_code'; value: string }
        | { key: 'service_point_types'; value: string[] }
        | { key: 'is_service_point_delivery'; value: boolean }
        | { key: 'is_business_delivery'; value: boolean }
      >;
    }>;
    destination: {
      country: string | undefined | null;
      postcode: string | undefined | null;
      city: string | undefined | null;
      address_1: string | undefined | null;
    };
  };
  checkoutExtensionData: any;
  displayPackageTitle: boolean;
};

type ShipmondoServicePoint = {
  address: string;
  address2: null;
  carrier_code: string;
  city: string;
  country: string;
  distance: number;
  drop_off_allowed: boolean;
  id: string;
  latitude: number;
  longitude: number;
  name: string;
  opening_hours: Array<string>;
  pickup_allowed: boolean;
  type: string;
  zipcode: string;
};

type typedUseState<T> = [T, Dispatch<SetStateAction<T>>];
