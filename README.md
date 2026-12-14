# Dolibarr ExtDirect

Dolibarr module to connect the Dolibarr ERP system to **Sencha Touch**, a high-performance HTML5 mobile application framework, or **Sencha Ext JS**, a business-grade web application development framework.

Ext Direct allows for seamless communication between the client-side and server-side. It uses raw HTTP posts with little overhead, which means low data bandwidth and improved performance.

The module provides a set of Ext Direct compatible PHP classes.

## Table of contents

- [CRUD methods](#crud-methods)
- [File uploads](#file-uploads)
- [Provided classes](#provided-classes)
- [Authentication system](#authentication-system)
- [Activity tracking system](#activity-tracking-system)
- [Usage and testing](#usage-and-testing)
- [Supported Dolibarr versions](#supported-dolibarr-versions)

## CRUD methods

You can seamlessly integrate the CRUD methods in your client-side data stores.

### PHP class

```php
class ExtDirectProduct extends Product
{
	public function __construct() {
		...
	}
	public function readProduct(stdClass $param) {
		...
	}
	public function createProduct($params) {
		...
	}
	public function updateProduct($params) {
		...
	}
	public function destroyProduct($params) {
		...
	}
}
```

### Client CRUD calls

Register the remoting API as a provider:

```js
Ext.ns("Ext.app.REMOTING_API");
Ext.app.REMOTING_API = {
	"id":"dolibarr_connector",
	"url":"http://localhost/dolibarr/htdocs/extdirect/router.php",
	"type":"remoting",
	"actions":{
		"ExtDirectProduct":[
			{"name":"readProduct","len":1},
			{"name":"createProduct","len":1},
			{"name":"updateProduct","len":1},
			{"name":"destroyProduct","len":1},
			{"name":"readProductList","len":1}
		],
		...
	},
	"total":2200
};
Ext.Direct.addProvider(Ext.app.REMOTING_API);
```

Connect your stores to the remote methods:

```js
Ext.getStore('product').setProxy({
	type: 'direct',
	api: {
		create: ExtDirectProduct.createProduct,
		read: ExtDirectProduct.readProduct,
		update: ExtDirectProduct.updateProduct,
		destroy: ExtDirectProduct.destroyProduct
	}
});

Ext.getStore('productlist').setProxy({
	type: 'direct',
	directFn: ExtDirectProduct.readProductList,
	reader: {
		rootProperty: 'data'
	}
});

// enable total property in result output
Ext.getStore('productlist').on('beforeload', function(store, operation, eOpts) {
	operation.setParams({
		include_total: true
	});
}, this);

Ext.getStore('productlist').load();
```

Create, read, update and delete records:

```js
var products = Ext.getStore('product');
var productData = {
	ref: 'CT0001',
	label: 'product 1',
	type: 0,
	description: 'product description',
	...
	barcode: '1234567890005',
	barcode_type: 2
};
var product = Ext.create('MyApp.model.Product', productData);

// create
products.add(product);
products.sync();

// read and update
products.clearFilter();
products.filter(Ext.create('Ext.util.Filter', {property:"ref", value:'CT0001'}));
products.load({
	callback: function (records) {
		Ext.Array.each(records, function (record) {
			record.set('description', 'updated product');
		});
		products.sync();
	}
});

// delete
products.removeAt(products.find('ref', 'CT0001'));
products.sync();
```

## File uploads

For client file uploads, create an upload fieldset like below and set the `extTID` field value with the related object id. Submit your form to `router.php`.

```js
{
	xtype: 'fieldset',
	itemId: 'filefieldset',
	title: 'File',
	items:[
		{
			xtype: 'hiddenfield',
			name: 'extType',
			value: "rpc"
		},
		{
			xtype: 'hiddenfield',
			itemId: 'exttid',
			name: 'extTID'
		},
		{
			xtype: 'hiddenfield',
			name: 'extAction',
			itemId: 'extaction',
			value: "ExtDirectCommande"
		},
		{
			xtype: 'hiddenfield',
			name: 'extMethod',
			value: "fileUpload"
		},
		{
			xtype: 'hiddenfield',
			name: 'extUpload',
			value: "true"
		},
		{
			xtype: "filefield",
			label: "Select file",
			capture: "environment",
			name: 'file'
		}
	]
}
```

## Provided classes

| Area | Class / module |
|------|----------------|
| Core | Authentication, Translation, Activity tracking |
| Sales | Products, Customer orders, Customer shipments |
| Third parties | Customers/Suppliers, Contacts |
| Purchasing | Supplier orders, Receptions |
| Stock and production | Inventories, Manufacture orders |
| Other | Categories, Agenda, Interventions |

Classes for external modules:

- [Shipment package](https://github.com/fappels/dolibarr-shipmentpackage)
- [Batch shipment](https://github.com/fappels/dolibarr-batchshipment) (master shipments)

> [!NOTE]
> New classes will be added.

## Authentication system

The module uses an authentication system different from the usual login/password authentication. Instead, authentication is done by sending a key for each app installation to the server.

1. In the module setup page the system administrator assigns a user to the installed application.
2. The module returns a unique access key to the app.

> [!WARNING]
> You can also enable auto user assignment in the module setup page. This is advised for testing or demo purposes only.

## Activity tracking system

Can be used to track when the client app is started, and when the app started editing or doing an action on a certain object.

The following items are tracked:

- user and user alias
- app name
- time
- activity name and activity status
- object id

## Usage and testing

For more details on how to use the classes in your client side code, examine the provided Jasmine unit tests in file `extdirect/testing/test.js`.

Run the tests with URL `http://your.server.net/.../htdocs/custom/extdirect/testing/`. Enable auto superAdmin assignment for this and set the admin language to `en_US`.

**Requirements for the tests to succeed:**

- At least three warehouses, 2 multiprice indexes, a product extrafield called `test` and one customer-supplier with rowid 1.
- Barcode module enabled with at least EAN13 activated.
- Agenda module enabled.
- Customer and supplier order modules enabled with stock increase/decrease enabled.

Demo data from `dev/initdemo` should work. Add two multiprice levels and a string extrafield `test` labeled `Test` with default value `test` in the product setup. Rename the admin username to `SuperAdmin`.

## Supported Dolibarr versions

| | Version |
|---|---|
| Min version | 10.0 |
| Max version | 25.0 |
