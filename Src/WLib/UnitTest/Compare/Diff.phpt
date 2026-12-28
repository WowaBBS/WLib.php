<?
NameSpace WLib\UnitTest\Compare;

//****************************************************************
// Comparison result. Diff() and _Diff() always return T_Diff:
//   State = True  - equal (identical for T_Identity)
//   State = Null  - loosely equal but not identical (Level Warning)
//   State = False - values differ
// T_Diff::Equal() is the shared equal result; only State is set there,
// the other fields keep their defaults.
//
//   Level  - "Error" or "Warning" for the test log
//   Reason - String or an array of message parts for the logger
//   Debug  - extra diagnostics (float bits, type info)

Class T_Diff
{
  Static $Equal=Null; // shared result for equal values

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

  Static Function Equal():Self { Return Self::$Equal??=New Self(['State'=>True]); }

  Static Function Make(String $Path, $Expected, $Actual, $Reason, $State=False, Array $Debug=[]):Self
  {
    $Level=$State===Null? 'Warning':'Error';
    Return New Self([
      'Path'    =>$Path    ,
      'Expected'=>$Expected,
      'Actual'  =>$Actual  ,
      'Reason'  =>$Reason  ,
      'Level'   =>$Level   ,
      'State'   =>$State   ,
      'Debug'   =>$Debug   ,
    ]);
  }

  Function IsEqual():Bool { Return $this->State===True; }


}
