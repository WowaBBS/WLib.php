<?
NameSpace WLib\UnitTest\Plan;

Class T_Test
{
  Var $Name             ='';
  Var $Parameters       =[];
  Var $Invoke           =Null;
  Var $Depends          =[];
  Var $Attributes       =[];
  Var $Args             =Null;
  Var $ExpectedException=Null;
  Var $Skip             =False;
  Var $Groups           =[];
  Var $Tags             =[];

  Function __Construct(Array $Args=[])
  {
    $this->Name             =$Args['Name'             ]?? '';
    $this->Parameters       =$Args['Parameters'       ]?? [];
    $this->Invoke           =$Args['Invoke'           ]?? Null;
    $this->Depends          =$Args['Depends'          ]?? [];
    $this->Attributes       =$Args['Attributes'       ]?? [];
    $this->Args             =$Args['Args'             ]?? Null;
    $this->ExpectedException=$Args['ExpectedException']?? Null;
    $this->Skip             =$Args['Skip'             ]?? False;
    $this->Groups           =$Args['Groups'           ]?? [];
    $this->Tags             =$Args['Tags'             ]?? [];
  }

  Function ResolveArgs(Array $ValueByType, Array $ValueByName)
  {
    If($this->Args!==Null)
      Return $this->Args;

    $Args=[];
    ForEach($this->Parameters As $Parameter)
    {
      $Arg_Name=$Parameter['Name'];
      If(Array_Key_Exists($Arg_Name, $ValueByName))
      {
        $Args[]=$ValueByName[$Arg_Name];
        Continue;
      }
      $Type=$Parameter['Type'];
      If(Array_Key_Exists($Type, $ValueByType))
      {
        $Args[]=$ValueByType[$Type];
        Continue;
      }
      Return False;
    }
    Return $Args;
  }

  Function MatchesException(\Throwable $Exception):Bool
  {
    If($this->ExpectedException===Null)
      Return False;
    Return (Bool)($this->ExpectedException)($Exception);
  }
}
