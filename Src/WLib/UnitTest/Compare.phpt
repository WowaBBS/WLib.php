<?
NameSpace WLib\UnitTest;
  $Loader->Load_Type('/UnitTest/Compare/Diff');

//****************************************************************
// Base comparer: the comparison protocol only.
//
//   Diff/IsEqual - compare two values (Null = equal, T_Diff = difference)
//   _Diff        - overridden by each comparer in Compare/
//   _MakeDiff    - builds the T_Diff object
//   Format       - string form of a difference
//
// Rule tables (Types, Fields) live in Compare/T_Root, options in children.
//
// Static factories:
//   T_Compare::Number(['Delta'=>1e-6])
//   T_Compare::String(['CaseSensitive'=>False])
//   T_Compare::Array(), T_Compare::Object(['Identity'=>True])
//   T_Compare::Identity(), T_Compare::Any()
//   T_Compare::Call($CallBack), T_Compare::Cast('Int')
//   T_Compare::Root([...]) - configured comparer with the rule tables

Class T_Compare
{
  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, Compare\T_Root $Root)
  {
    Return $Expected===$Actual? Null:$this->_MakeDiff($Path, $Expected, $Actual, 'values differ');
  }

  Function Diff($Expected, $Actual, String $Path='')
  {
    $Seen=[];
    $Root=$this InstanceOf Compare\T_Root? $this:Compare\T_Root::Default();
    Return $this->_Diff($Expected, $Actual, $Path, $Seen, $Root);
  }

  Function IsEqual($Expected, $Actual, String $Path=''):Bool
  {
    Return $this->Diff($Expected, $Actual, $Path)===Null;
  }

  // A leaf comparer is its own type/field comparer. T_Root overrides these
  // with the rule tables; nested lookup is inherited from here.
  Function ByType(String $Type):T_Compare { Return $this; }

  Function ByField(String $Name):T_Compare { Return $this; }

  Function ByPath(Array $Path):T_Compare
  {
    $Cmp=$this;
    ForEach($Path As $Key)
      $Cmp=$Cmp->ByField((String)$Key);
    Return $Cmp;
  }

  Function Format(Compare\T_Diff $Diff):String
  {
    Return $Diff->ToString();
  }

  //****************************************************************
  // Static factories

  Static Function Number  (Array $Args=[]):Compare\T_Number  { Return New Compare\T_Number  ($Args); }
  Static Function String  (Array $Args=[]):Compare\T_String  { Return New Compare\T_String  ($Args); }
  Static Function Array   (Array $Args=[]):Compare\T_Array   { Return New Compare\T_Array   ($Args); }
  Static Function Object  (Array $Args=[]):Compare\T_Object  { Return New Compare\T_Object  ($Args); }

  Static Function Weak(T_Compare $Comparer):Compare\T_Weak { Return Compare\T_Weak::Get($Comparer); }

  Static Function Identity ():Compare\T_Identity { Return Compare\T_Root::DefaultTypes()['Identity' ]; }
  Static Function Any      ():Compare\T_Any      { Return Compare\T_Root::DefaultTypes()['Any'      ]; }
  Static Function Call(Callable $CallBack ):Compare\T_Call { Return New Compare\T_Call(['CallBack' =>$CallBack ]); }
  Static Function Cast(String   $Type     ):Compare\T_Cast { Return New Compare\T_Cast(['Type'     =>$Type     ]); }

  Static Function Root(Array $Args=[]):Compare\T_Root { Return $Args? New Compare\T_Root($Args):Compare\T_Root::Default(); }

  //****************************************************************

  Protected Function _MakeDiff(String $Path, $Expected, $Actual, String $Reason):Compare\T_Diff
  {
    Return New Compare\T_Diff([
      'Path'     =>$Path     ,
      'Expected' =>$Expected ,
      'Actual'   =>$Actual   ,
      'Reason'   =>$Reason   ,
    ]);
  }
}
