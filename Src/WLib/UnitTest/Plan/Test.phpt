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
}
