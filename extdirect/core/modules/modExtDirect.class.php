<?php
/* Copyright (C) 2007-2012 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2012-2013 Francis Appels       <francis.appels@z-application.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

/**
 *  \defgroup   Module Dolibarr ExtDirect
 *  \brief      Module description and activation of DirectConnect module,
 *              a module wich enable external connections to applications using Ext.direct proxy
 *  \file       htdocs/extdirect/core/modules/modExtDirect.class.php
 */
include_once DOL_DOCUMENT_ROOT ."/core/modules/DolibarrModules.class.php";
dol_include_once("/extdirect/class/extdirect.class.php");

/**
 *  Description and activation class for module ExtDirect
 */
class modExtDirect extends DolibarrModules
{
	/**
	 *   Constructor. Define names, constants, directories, boxes, permissions
	 *
	 *   @param      DoliDB     $db      Database handler
	 */
	public function __construct($db)
	{
		global $langs,$conf;

		$this->db = $db;

		// Id for module (must be unique).
		// Use here a free id (See in Home -> System information -> Dolibarr for list of used modules id).
		$this->numero = 202003;
		// Key text used to identify module (for permissions, menus, etc...)
		$this->rights_class = 'extdirect';

		// Family can be 'crm','financial','hr','projects','products','ecm','technic','other'
		// It is used to group modules in module setup page
		$this->family = "technic";
		// Module label (no space allowed), used if translation string 'ModuleXXXName'
		// not found (where XXX is value of numeric property 'numero' of module)
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		// Module description, used if translation string 'ModuleXXXDesc'
		// not found (where XXX is value of numeric property 'numero' of module)
		$this->description = "Connect to external applications which use Sencha Ext.direct";
		// Possible values for version are: 'development', 'experimental', 'dolibarr' or version
		$this->version = '1.0.91';
		// Key used in llx_const table to save module status enabled/disabled
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		// Name of image file used for this module.
		// If file is in theme/yourtheme/img directory under name object_pictovalue.png, use this->picto='pictovalue'
		// If file is in module/img directory under name object_pictovalue.png, use this->picto='pictovalue@module'
		$this->picto='technic';

		// Defined all module parts (triggers, login, substitutions, menus, css, etc...)
		// for default path (eg: /mymodule/core/xxxxx) (0=disable, 1=enable)
		// for specific path of parts (eg: /mymodule/core/modules/barcode)
		// for specific css file (eg: /mymodule/css/mymodule.css.php)
		$this->module_parts = array(
			'triggers' => 1,                         // Set this to 1 if module has its own trigger directory
			'login' => 0,                            // Set this to 1 if module has its own login method directory
			'substitutions' => 0,                    // Set this to 1 if module has its own substitution function file
			'menus' => 0,                            // Set this to 1 if module has its own menus handler directory
			'barcode' => 0,                          // Set this to 1 if module has its own barcode directory
			'models' => 0                            // Set this to 1 if module has its own models directory
		);

		// Data directories to create when module is enabled.
		// Example: this->dirs = array("/mymodule/temp");
		$this->dirs = array();

		// Config pages. Put here list of php page, stored into mymodule/admin directory, to use to setup module.
		$this->config_page_url = array("extdirect.php@extdirect");

		// Dependencies
		$this->depends = array("modProduct","modStock","modExpedition");       // List of modules id that must be enabled if this module is enabled
		$this->requiredby = array();    // List of modules id to disable if this one is disabled
		$this->phpmin = array(5,2);                 // Minimum version of PHP required by module
		$this->need_dolibarr_version = array(4,0);  // Minimum version of Dolibarr required by module
		$this->langfiles = array("extdirect@extdirect");

		// Constants
		// List of particular constants to add when module is enabled
		// (key, 'chaine', value, desc, visible, 'current' or 'allentities', deleteonunactive)
		$this->const=array();

		// Array to add new pages in new tabs

		$this->tabs = array();

		// Dictionnaries
		if (! isset($conf->extdirect->enabled)) {
			$conf->extdirect=new stdClass();
			$conf->extdirect->enabled=0;
		}
		$this->dictionaries=array();

		// Boxes
		// Add here list of php file(s) stored in core/boxes that contains class to show a box.
		$this->boxes = array();         // List of boxes
		$r=0;

		// Permissions
		$this->rights = array();        // Permission array used by this module
		$r=0;

		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + $r + 1);
		$this->rights[$r][1] = 'AllowDispatch';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'Dispatch';
		$this->rights[$r][5] = 'allow';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + $r + 1);
		$this->rights[$r][1] = 'AllowPurchase';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'Purchase';
		$this->rights[$r][5] = 'allow';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + $r + 1);
		$this->rights[$r][1] = 'AllowOrder';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'Order';
		$this->rights[$r][5] = 'allow';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + $r + 1);
		$this->rights[$r][1] = 'AllowPicking';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'Picking';
		$this->rights[$r][5] = 'allow';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + $r + 1);
		$this->rights[$r][1] = 'AllowShipping';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'Shipment';
		$this->rights[$r][5] = 'allow';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + $r + 1);
		$this->rights[$r][1] = 'AllowInventory';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'Inventory';
		$this->rights[$r][5] = 'allow';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + $r + 1);
		$this->rights[$r][1] = 'AllowRemove';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'Remove';
		$this->rights[$r][5] = 'allow';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + $r + 1);
		$this->rights[$r][1] = 'AllowInventoryPlus';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'InventoryPlus';
		$this->rights[$r][5] = 'allow';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + $r + 1);
		$this->rights[$r][1] = 'AllowManufactureOrder';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'ManufactureOrder';
		$this->rights[$r][5] = 'allow';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + $r + 1);
		$this->rights[$r][1] = 'AllowProspect';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'Prospect';
		$this->rights[$r][5] = 'allow';
	}

	/**
	 *      Function called when module is enabled.
	 *      The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 *      It also creates data directories
	 *
	 *      @param      string  $options    Options when enabling module ('', 'noboxes')
	 *      @return     int                 1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		global $conf;

		$sql = array();

		// one time cleanup of the transient activity history before we enable auto activity purge
		if (!isset($conf->global->DIRECTCONNECT_ACTIVITY_PURGE_DAYS)) {
			$resql = $this->db->query("TRUNCATE TABLE " . MAIN_DB_PREFIX . "extdirect_activity");
			// table does not exist on first install, nothing to clean then
			if ($resql || !$this->db->query("SELECT 1 FROM " . MAIN_DB_PREFIX . "extdirect_activity LIMIT 1")) {
				dolibarr_set_const($this->db, 'DIRECTCONNECT_ACTIVITY_PURGE_DAYS', '100', 'chaine', 1, 'Days to keep app activities, older activities are deleted on connect (0=never delete)', 0);
			}
		}

		$result=$this->_load_tables('/extdirect/sql/');
		if ($result < 0) return -1; // Do not activate module if not allowed errors found on module SQL queries (the _load_table run sql with run_sql with error allowed parameter to 'default')
		// set default constant on first enable
		if (!isset($conf->global->DIRECTCONNECT_AUTO_ASIGN)) {
			dolibarr_set_const($this->db, 'DIRECTCONNECT_AUTO_ASIGN', '0', 'yesno', 1, 'Automatic user asignment to application id', 0);
		}
		if (!isset($conf->global->DIRECTCONNECT_AUTO_USER)) {
			dolibarr_set_const($this->db, 'DIRECTCONNECT_AUTO_USER', '', 'chaine', 1, 'Automatic asigned user id', 0);
		}

		return $this->_init($sql, $options);
	}

	/**
	 *      Function called when module is disabled.
	 *      Remove from database constants, boxes and permissions from Dolibarr database.
	 *      Data directories are not deleted
	 *
	 *      @param      string  $options    Options when enabling module ('', 'noboxes')
	 *      @return     int                 1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();

		return $this->_remove($sql, $options);
	}
}
