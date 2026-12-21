<?
NameSpace WLib\UnitTest;

// Ephemeral event object for I_Report. The same object may be reused;
// a reporter must not keep it after Report_End().

Class T_Report
{
  Var $Type     ='';
  Var $Name     ='';
  Var $Kind     ='';
  Var $Passed   =Null;
  Var $Message  ='';
  Var $Expected =Null;
  Var $Actual   =Null;
  Var $Diff     =Null;
  Var $Exception=Null;
  Var $Skipped  =False;
  Var $Groups   =[];
  Var $Tags     =[];

  Function __Construct(Array $Args=[])
  {
    $this->Type     =$Args['Type'     ]?? '';
    $this->Name     =$Args['Name'     ]?? '';
    $this->Kind     =$Args['Kind'     ]?? '';
    $this->Passed   =$Args['Passed'   ]?? Null;
    $this->Message  =$Args['Message'  ]?? '';
    $this->Expected =$Args['Expected' ]?? Null;
    $this->Actual   =$Args['Actual'   ]?? Null;
    $this->Diff     =$Args['Diff'     ]?? Null;
    $this->Exception=$Args['Exception']?? Null;
    $this->Skipped  =$Args['Skipped'  ]?? False;
    $this->Groups   =$Args['Groups'   ]?? [];
    $this->Tags     =$Args['Tags'     ]?? [];
  }
}
