<?
NameSpace WLib\UnitTest\Plan;

Class T_Case
{
  Var $Name      ='';
  Var $Groups    =[];
  Var $Tags      =[];
  Var $Skip      =False;
  Var $Attributes=[];
  Var $Tests     =[];

  Function __Construct(Array $Args=[])
  {
    $this->Name      =$Args['Name'      ]?? '';
    $this->Groups    =$Args['Groups'    ]?? [];
    $this->Tags      =$Args['Tags'      ]?? [];
    $this->Skip      =$Args['Skip'      ]?? False;
    $this->Attributes=$Args['Attributes']?? [];
    $this->Tests     =$Args['Tests'     ]?? [];
  }
}
