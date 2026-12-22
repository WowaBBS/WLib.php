<?
NameSpace WLib\UnitTest\Plan;

  Use \ReflectionClass;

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

  Static Function FromObject($Object):Self
  {
    $Class=New ReflectionClass($Object);
    $Tests=[];
    ForEach(Self::_GetTestMethods($Class) As $Method)
    {
      $Parameters=[];
      ForEach($Method->GetParameters() As $Parameter)
        $Parameters[]=[
          'Name'=>$Parameter->GetName(),
          'Type'=>(String)$Parameter->GetType(),
        ];
      $Tests[]=New T_Test([
        'Name'       =>$Method->GetShortName(),
        'Parameters' =>$Parameters,
        'Invoke'     =>Static Fn(Array $Args)=>$Method->InvokeArgs($Object, $Args),
        'Depends'    =>[],
        'Attributes' =>$Method->GetAttributes(),
      ]);
    }
    Return New Self([
      'Name'       =>$Class->GetName(),
      'Groups'     =>[],
      'Tags'       =>[],
      'Skip'       =>False,
      'Attributes' =>$Class->GetAttributes(),
      'Tests'      =>$Tests,
    ]);
  }

  Protected Static Function _GetTestMethods(ReflectionClass $Class):Array
  {
    $Res=[];
    $CaseName=$Class->GetName();
    ForEach($Class->GetMethods() As $Method)
    {
      If($Method->GetDeclaringClass()->GetName()!==$CaseName) Continue; //TODO: AllowClasses
      If($Method->IsAbstract()) Continue;

      $Method_Name=$Method->GetShortName();
      If(!Str_Starts_With($Method_Name, 'Test')) Continue;
      $Res[]=$Method;
    }
    Return $Res;
  }

  Function ByName():Array
  {
    $Res=[];
    ForEach($this->Tests As $Test)
      $Res[$Test->Name]=$Test;
    Return $Res;
  }

  Function Order():Array
  {
    $ByName=$this->ByName();
    $Order=[]; $Visited=[];
    ForEach(Array_Keys($ByName) As $Name)
      $this->_Visit($Name, $ByName, $Order, $Visited);
    Return $Order;
  }

  Function SkipReason(T_Test $Test, Array $Results):?String
  {
    $Skip=$Test->Skip;
    If(!$Skip)
      $Skip=$this->Skip;
    If($Skip)
      Return Is_String($Skip)? $Skip:'';

    $ByName=$this->ByName();
    ForEach($Test->Depends As $Depend)
    {
      If(!IsSet($ByName[$Depend]))
        Return 'Unknown dependency: '.$Depend;
      If(!IsSet($Results[$Depend]))
        Return 'Dependency not finished: '.$Depend;
      $Result=$Results[$Depend];
      If($Result['Skipped'] || !$Result['Passed'])
        Return 'Dependency failed: '.$Depend;
    }
    Return Null;
  }

  Protected Function _Visit(String $Name, Array $ByName, Array &$Order, Array &$Visited):Void
  {
    If(IsSet($Visited[$Name]))
      Return;
    $Visited[$Name]=True;
    If(IsSet($ByName[$Name]))
    {
      ForEach($ByName[$Name]->Depends As $Depend)
        If(IsSet($ByName[$Depend]))
          $this->_Visit($Depend, $ByName, $Order, $Visited);
      $Order[]=$Name;
    }
  }
}
