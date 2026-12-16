<?
NameSpace WLib\UnitTest\Compare;

//****************************************************************
// Comparison result: a difference between Expected and Actual.
// _MakeDiff() and T_Identity::Identical() both return this object.
//
//   State  - True|False|Null, used by T_Identity:
//            True  = identical,
//            Null  = loosely equal but not identical (Level Warning),
//            False = values differ
//   Level  - "Error" or "Warning" for the test log
//   Debug  - extra diagnostics (float bits, type info)

Class T_Diff
{
  Var $Path     ='';
  Var $Expected =Null;
  Var $Actual   =Null;
  Var $Reason   ='';
  Var $Level    ='Error';
  Var $State    =False;
  Var $Debug    =[];

  Function __Construct(Array $Args=[])
  {
    $this->Path    =$Args['Path'    ]?? $this->Path    ;
    $this->Expected=$Args['Expected']?? Null           ;
    $this->Actual  =$Args['Actual'  ]?? Null           ;
    $this->Reason  =$Args['Reason'  ]?? $this->Reason  ;
    $this->Level   =$Args['Level'   ]?? $this->Level   ;
    $this->State   =Array_Key_Exists('State', $Args)? $Args['State']:False;
    $this->Debug   =$Args['Debug'   ]?? $this->Debug   ;
  }

  Function ToString():String
  {
    $Where=$this->Path!==''? 'at "'.$this->Path.'"':'(root)';
    Return $Where.': '.$this->Reason
      .'; expected '.$this->_Print($this->Expected)
      .', actual '  .$this->_Print($this->Actual);
  }

  Protected Function _Print($Value):String
  {
    If(Is_Object($Value))
      Return Get_Class($Value);
    If(Is_Array($Value))
      Return 'array('.Count($Value).')';
    $Res=Var_Export($Value, True);
    If(StrLen($Res)>80)
      $Res=SubStr($Res, 0, 77).'...';
    Return $Res;
  }
}
